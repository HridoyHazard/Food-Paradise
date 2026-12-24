<?php
/**
 * Food Paradise — validated image uploads.
 *
 * Security measures:
 *  - extension + real-MIME whitelist (finfo)
 *  - size cap
 *  - random file names (no user-controlled paths)
 *  - uploads/.htaccess blocks script execution
 *  - images are re-encoded server-side to strip any embedded payloads
 */

const UPLOAD_EXT_MIME = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
    'gif'  => 'image/gif',
];

/**
 * Handle one uploaded image from $_FILES.
 *
 * @return array{ok:bool,filename?:string,error?:string}
 */
function handle_image_upload(string $field): array
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null]; // nothing uploaded — not an error
    }
    $file = $_FILES[$field];
    if (!is_array($file) || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null)) {
        return ['ok' => false, 'error' => 'Invalid upload.'];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Image is larger than the server upload limit.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed (error code ' . (int) $file['error'] . ').'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Image is larger than the ' . (int) (MAX_UPLOAD_BYTES / 1048576) . ' MB limit.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid upload.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset(UPLOAD_EXT_MIME[$ext])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, WEBP and GIF images are allowed.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime !== UPLOAD_EXT_MIME[$ext]) {
        return ['ok' => false, 'error' => 'That file is not a valid image.'];
    }

    // Verify it is a real, decodable image.
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return ['ok' => false, 'error' => 'That file is not a valid image.'];
    }
    if ($info[0] > 4000 || $info[1] > 4000) {
        return ['ok' => false, 'error' => 'Image dimensions exceed 4000×4000.'];
    }

    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        return ['ok' => false, 'error' => 'The uploads folder could not be created.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $target = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    // Re-encode the image through GD: any embedded payload (polyglot files)
    // is stripped because only decoded pixel data is written back.
    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring(file_get_contents($file['tmp_name']));
        if ($img === false) {
            return ['ok' => false, 'error' => 'That file is not a valid image.'];
        }
        $sourceWidth = (int) $info[0];
        $sourceHeight = (int) $info[1];
        // Re-encoding strips EXIF, so apply phone-photo orientation first.
        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file['tmp_name']);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle !== 0) {
                $rotated = @imagerotate($img, $angle, 0);
                if ($rotated !== false) {
                    imagedestroy($img);
                    $img = $rotated;
                    if (abs($angle) === 90) {
                        [$sourceWidth, $sourceHeight] = [$sourceHeight, $sourceWidth];
                    }
                }
            }
        }
        $saved = false;
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                $saved = imagejpeg($img, $target, 90);
                break;
            case 'png':
                $saved = imagepng($img, $target, 6);
                break;
            case 'webp':
                $saved = function_exists('imagewebp') ? imagewebp($img, $target, 90) : false;
                break;
            case 'gif':
                $saved = imagegif($img, $target); // animation is flattened
                break;
        }
        if (!$saved) {
            imagedestroy($img);
            @unlink($target);
            return ['ok' => false, 'error' => 'Could not process the uploaded image (format unsupported by this server).'];
        }
        create_upload_variants($img, pathinfo($filename, PATHINFO_FILENAME), $sourceWidth, $sourceHeight);
        imagedestroy($img);
        return ['ok' => true, 'filename' => $filename];
    }

    // GD unavailable: refuse rather than store un-re-encoded bytes.
    return ['ok' => false, 'error' => 'Image processing (PHP GD extension) is not available on this server.'];
}

/**
 * Create lightweight WebP derivatives (480w / 960w) from an already-decoded
 * GD image so cards and galleries never download full-size originals.
 * Variants are optional: the original remains the universal fallback.
 */
function create_upload_variants($image, string $baseName, int $sourceWidth, int $sourceHeight): void
{
    if (!function_exists('imagewebp') || $sourceWidth < 1 || $sourceHeight < 1) {
        return;
    }
    if (function_exists('imagepalettetotruecolor')) {
        @imagepalettetotruecolor($image);
    }

    foreach ([480, 960] as $width) {
        if ($width >= $sourceWidth) {
            continue;
        }
        $height = max(1, (int) round($sourceHeight * ($width / $sourceWidth)));
        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            continue;
        }
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);
        @imagewebp($canvas, UPLOAD_DIR . DIRECTORY_SEPARATOR . $baseName . '-' . $width . '.webp', 82);
        imagedestroy($canvas);
    }
}

/** Delete an uploaded image by bare filename (never a path from user input). */
function delete_uploaded_image(?string $filename): void
{
    $filename = trim((string) $filename);
    if ($filename !== '' && preg_match('#^[A-Za-z0-9][A-Za-z0-9._\-]*$#', $filename)) {
        $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
        $base = pathinfo($filename, PATHINFO_FILENAME);
        foreach ([480, 960] as $width) {
            $variant = UPLOAD_DIR . DIRECTORY_SEPARATOR . $base . '-' . $width . '.webp';
            if (is_file($variant)) {
                @unlink($variant);
            }
        }
    }
}
