<?php
/**
 * Rebuild responsive WebP derivatives for bundled images:
 *   php tools/generate-image-variants.php
 *
 * Uploaded images get their variants automatically in includes/uploads.php.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!extension_loaded('gd') || !function_exists('imagewebp')) {
    fwrite(STDERR, "PHP GD with WebP support is required.\n");
    exit(1);
}

$root = dirname(__DIR__);
$sourceDir = $root . DIRECTORY_SEPARATOR . 'img';
$outputDir = $sourceDir . DIRECTORY_SEPARATOR . 'opt';
if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true) && !is_dir($outputDir)) {
    fwrite(STDERR, "Could not create img/opt.\n");
    exit(1);
}

$written = 0;
$files = [];
foreach (['jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'] as $ext) {
    $files = array_merge($files, glob($sourceDir . DIRECTORY_SEPARATOR . '*.' . $ext) ?: []);
}
foreach (array_unique($files) as $file) {
    $name = pathinfo($file, PATHINFO_FILENAME);
    if (strpos(strtolower($name), 'logo') === 0) {
        continue; // small UI marks do not benefit from variants
    }
    $info = @getimagesize($file);
    if (!$info || $info[0] < 1 || $info[1] < 1) {
        continue;
    }
    $image = @imagecreatefromstring((string) file_get_contents($file));
    if (!$image) {
        continue;
    }
    if (function_exists('imagepalettetotruecolor')) {
        @imagepalettetotruecolor($image);
    }
    foreach ([480, 960] as $width) {
        if ($width >= $info[0]) {
            continue;
        }
        $height = max(1, (int) round($info[1] * ($width / $info[0])));
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        $target = $outputDir . DIRECTORY_SEPARATOR . $name . '-' . $width . '.webp';
        if (imagewebp($canvas, $target, 82)) {
            $written++;
        }
        imagedestroy($canvas);
    }
    imagedestroy($image);
}

echo "Generated {$written} WebP variants in img/opt.\n";
