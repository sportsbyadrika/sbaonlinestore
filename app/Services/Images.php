<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserError;

final class Images
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_PIXELS = 24_000_000;

    /**
     * Uploaded files are never stored as received: each is decoded and re-encoded to WebP under
     * a random name, which strips metadata and anything hidden inside the file.
     */
    public static function store(array $file, int $maxSide = 1200): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $tooBig = in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            throw new UserError($tooBig ? 'That image is too large. The limit is 5 MB.' : 'The image could not be uploaded.');
        }
        if (!is_uploaded_file($file['tmp_name']) || $file['size'] > self::MAX_BYTES) {
            throw new UserError('That image is too large. The limit is 5 MB.');
        }
        $info = @getimagesize($file['tmp_name']);
        $readers = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
        if (!$info || !isset($readers[$info[2]])) {
            throw new UserError('Please upload a JPG, PNG or WebP image.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new UserError('That image has too many pixels. Please resize it to under 24 megapixels.');
        }
        $image = @$readers[$info[2]]($file['tmp_name']);
        if (!$image) {
            throw new UserError('That image appears to be damaged.');
        }
        imagepalettetotruecolor($image);
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (@exif_read_data($file['tmp_name']) ?: [])['Orientation'] ?? 1;
            $degrees = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            $image = $degrees ? imagerotate($image, $degrees, 0) : $image;
        }
        $scale = min(1, $maxSide / max(imagesx($image), imagesy($image)));
        if ($scale < 1) {
            $image = imagescale($image, max(1, (int) round(imagesx($image) * $scale)), max(1, (int) round(imagesy($image) * $scale)));
        }
        imagesavealpha($image, true);
        $path = 'uploads/' . bin2hex(random_bytes(16)) . '.webp';
        if (!imagewebp($image, BASE_PATH . '/public/' . $path, 84)) {
            throw new \RuntimeException('Could not write to public/uploads.');
        }
        return $path;
    }

    /** Turns PHP's awkward multi-file array into a list of single files, skipping empty slots. */
    public static function uploaded(string $field): array
    {
        $files = $_FILES[$field] ?? null;
        if ($files === null) {
            return [];
        }
        $list = [];
        foreach ((array) $files['name'] as $i => $name) {
            $file = [];
            foreach (['tmp_name', 'error', 'size'] as $key) {
                $file[$key] = is_array($files[$key]) ? $files[$key][$i] : $files[$key];
            }
            if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
                $list[] = $file;
            }
        }
        return $list;
    }

    public static function delete(string $path): void
    {
        if (preg_match('#^uploads/[0-9a-f]{32}\.webp$#', $path) && is_file(BASE_PATH . '/public/' . $path)) {
            unlink(BASE_PATH . '/public/' . $path);
        }
    }
}
