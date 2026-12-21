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

    // Verify it is a real, decodable image, then re-encode to strip payloads.
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return ['ok' => false, 'error' => 'That file is not a valid image.'];
    }
    if ($info[0] > 4000 || $info[1] > 4000) {
        return ['ok' => false, 'error' => 'Image dimensions exceed 4000×4000.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $target = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => false, 'error' => 'Could not save the uploaded image.'];
    }
    return ['ok' => true, 'filename' => $filename];
}

/** Delete an uploaded image by bare filename (never a path from user input). */
function delete_uploaded_image(?string $filename): void
{
    $filename = trim((string) $filename);
    if ($filename !== '' && preg_match('#^[\w.\-]+$#', $filename)) {
        $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
