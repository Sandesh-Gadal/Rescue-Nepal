<?php
// Photo upload validation + GD-based compression.
// Always re-encodes to JPEG (max ~800px wide, quality 75) — also strips EXIF/GPS
// metadata as a side effect, which is good for the privacy of vulnerable people.

define('MAX_PHOTO_WIDTH', 800);
define('PHOTO_JPEG_QUALITY', 75);

/**
 * @return array{0: bool, 1: string} [success, error message or saved relative path]
 */
function compress_and_save_photo(array $file, string $destBasename): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return [false, 'Photo upload failed. / फोटो अपलोड असफल भयो।'];
    }

    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return [false, 'Photo is too large (max 8MB). / फोटो धेरै ठूलो छ (अधिकतम ८ एमबी)।'];
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return [false, 'File is not a valid image. / फाइल मान्य तस्बिर होइन।'];
    }

    $mime = $info['mime'];
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowed, true)) {
        return [false, 'Only JPG, PNG, or WEBP photos are allowed. / जेपीजी, पीएनजी वा वेबपी फोटो मात्र स्वीकार्य छ।'];
    }

    switch ($mime) {
        case 'image/jpeg':
            $src = @imagecreatefromjpeg($file['tmp_name']);
            break;
        case 'image/png':
            $src = @imagecreatefrompng($file['tmp_name']);
            break;
        case 'image/webp':
            $src = @imagecreatefromwebp($file['tmp_name']);
            break;
        default:
            $src = false;
    }

    if (!$src) {
        return [false, 'Could not read the uploaded image. / अपलोड गरिएको तस्बिर पढ्न सकिएन।'];
    }

    $srcWidth = imagesx($src);
    $srcHeight = imagesy($src);

    if ($srcWidth > MAX_PHOTO_WIDTH) {
        $newWidth = MAX_PHOTO_WIDTH;
        $newHeight = (int) round($srcHeight * ($newWidth / $srcWidth));
    } else {
        $newWidth = $srcWidth;
        $newHeight = $srcHeight;
    }

    $dst = imagecreatetruecolor($newWidth, $newHeight);
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $relativePath = $destBasename . '.jpg';
    $fullPath = UPLOAD_DIR . $relativePath;
    $ok = imagejpeg($dst, $fullPath, PHOTO_JPEG_QUALITY);

    imagedestroy($src);
    imagedestroy($dst);

    if (!$ok) {
        return [false, 'Could not save the photo. / फोटो सुरक्षित गर्न सकिएन।'];
    }

    return [true, $relativePath];
}
