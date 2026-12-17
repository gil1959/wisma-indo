<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageWebpService
{
    /**
     * Allowed real MIME types for raster image uploads.
     *
     * @var array<string, string>
     */
    protected static $allowedImageMimes = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
    ];

    /**
     * Strictly forbidden extensions regardless of MIME spoofing.
     *
     * @var array<int, string>
     */
    protected static $blockedExtensions = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'exe', 'sh', 'bat', 'cmd', 'com', 'js', 'jsp', 'asp', 'aspx', 'pl', 'py', 'cgi', 'htaccess',
    ];

    /**
     * Validate an uploaded file's real MIME type and extension to prevent shell/PHP upload attacks.
     */
    public function assertSafeImageFile(UploadedFile $file): string
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (in_array($ext, self::$blockedExtensions, true)) {
            throw new \InvalidArgumentException('Ekstensi file tidak diizinkan demi keamanan.');
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new \InvalidArgumentException('File upload tidak valid.');
        }

        $detectedMime = $this->detectRealMime($realPath);
        if (!$detectedMime || !isset(self::$allowedImageMimes[$detectedMime])) {
            throw new \InvalidArgumentException('Tipe file gambar tidak valid (' . ($detectedMime ?: 'unknown') . ').');
        }

        // Extra check: verify valid image dimensions via getimagesize
        $imgInfo = @getimagesize($realPath);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
            throw new \InvalidArgumentException('File bukan gambar raster yang valid.');
        }

        return $detectedMime;
    }

    /**
     * Store an UploadedFile on the `public` disk, automatically resizing (maxWidth=1600px)
     * and converting to WebP (quality 80-82), removing the raw original.
     *
     * Returns relative path on `public` disk (e.g. `listings/xxxx.webp`).
     */
    public function store(UploadedFile $file, string $directory, int $maxWidth = 1600, int $quality = 82): string
    {
        $mime = $this->assertSafeImageFile($file);
        $directory = trim(str_replace('\\', '/', $directory), '/');
        $realPath = $file->getRealPath();

        $binary = @file_get_contents($realPath);
        if ($binary === false || $binary === '') {
            throw new \RuntimeException('Gagal membaca file gambar.');
        }

        $webpPath = $this->convertBinaryAndStore($binary, $mime, $directory, $maxWidth, $quality);
        if ($webpPath !== null) {
            return $webpPath;
        }

        // Fallback if host PHP lacks both GD WebP and Imagick WebP: store strictly validated image
        $safeExt = self::$allowedImageMimes[$mime] ?? 'jpg';
        $relativePath = $directory . '/' . Str::random(28) . '.' . $safeExt;
        Storage::disk('public')->put($relativePath, $binary);

        return $relativePath;
    }

    /**
     * Convenience helper returning portable public URL (`/storage/...`).
     */
    public function storePublicUrl(UploadedFile $file, string $directory, int $maxWidth = 1600, int $quality = 82): string
    {
        return '/storage/' . $this->store($file, $directory, $maxWidth, $quality);
    }

    /**
     * Convert raw image binary (e.g. from external download or Base64) to resized WebP on `public` disk.
     * Returns portable public URL `/storage/...` or null if invalid image binary.
     */
    public function storeBinaryAsWebpUrl(string $binary, string $directory, int $maxWidth = 1600, int $quality = 82): ?string
    {
        if ($binary === '' || strlen($binary) > 15 * 1024 * 1024) {
            return null;
        }

        $imgInfo = @getimagesizefromstring($binary);
        if (!is_array($imgInfo) || empty($imgInfo['mime']) || !isset(self::$allowedImageMimes[$imgInfo['mime']])) {
            return null;
        }

        $mime = $imgInfo['mime'];
        $directory = trim(str_replace('\\', '/', $directory), '/');

        $webpPath = $this->convertBinaryAndStore($binary, $mime, $directory, $maxWidth, $quality);
        if ($webpPath !== null) {
            return '/storage/' . $webpPath;
        }

        $safeExt = self::$allowedImageMimes[$mime];
        $relativePath = $directory . '/' . Str::random(28) . '.' . $safeExt;
        Storage::disk('public')->put($relativePath, $binary);

        return '/storage/' . $relativePath;
    }

    /**
     * Convert an already-stored file on `public` disk (e.g. after watermarking) into WebP
     * and delete the original raw file. Returns new relative path on `public` disk.
     */
    public function convertExistingDiskFileToWebp(string $relativePath, int $maxWidth = 1600, int $quality = 82): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!Storage::disk('public')->exists($relativePath)) {
            return $relativePath;
        }

        $absPath = Storage::disk('public')->path($relativePath);
        $binary = @file_get_contents($absPath);
        if ($binary === false || $binary === '') {
            return $relativePath;
        }

        $mime = $this->detectRealMime($absPath);
        if (!$mime || !isset(self::$allowedImageMimes[$mime])) {
            return $relativePath;
        }

        $dir = dirname($relativePath);
        $dir = ($dir === '.' ? '' : trim($dir, '/'));

        $webpPath = $this->convertBinaryAndStore($binary, $mime, $dir, $maxWidth, $quality);
        if ($webpPath !== null && $webpPath !== $relativePath) {
            // Remove raw original file after successful WebP conversion
            Storage::disk('public')->delete($relativePath);
            return $webpPath;
        }

        return $relativePath;
    }

    /**
     * Core conversion engine supporting Imagick and PHP GD with proportional resize (maxWidth <= 1600px).
     */
    protected function convertBinaryAndStore(string $binary, string $mime, string $directory, int $maxWidth, int $quality): ?string
    {
        $filename = Str::random(28) . '.webp';
        $relativePath = ($directory !== '' ? $directory . '/' : '') . $filename;
        $tmpOut = tempnam(sys_get_temp_dir(), 'wsm_webp_');

        if (!$tmpOut) {
            return null;
        }

        try {
            // Engine 1: Imagick (if installed with WebP support)
            if (extension_loaded('imagick') && class_exists(\Imagick::class)) {
                $formats = \Imagick::queryFormats('WEBP');
                if (!empty($formats)) {
                    $im = new \Imagick();
                    $im->readImageBlob($binary);
                    if ($im->getNumberImages() > 1) {
                        $im = $im->coalesceImages();
                        $im->setIteratorIndex(0);
                    }
                    $im->autoOrient();
                    if ($im->getImageWidth() > $maxWidth) {
                        $im->resizeImage($maxWidth, 0, \Imagick::FILTER_LANCZOS, 1);
                    }
                    $im->stripImage();
                    $im->setImageFormat('webp');
                    $im->setImageCompressionQuality($quality);
                    $im->writeImage($tmpOut);
                    $im->clear();
                    $im->destroy();

                    $webpBytes = @file_get_contents($tmpOut);
                    if ($webpBytes !== false && strlen($webpBytes) > 0) {
                        Storage::disk('public')->put($relativePath, $webpBytes);
                        return $relativePath;
                    }
                }
            }

            // Engine 2: PHP GD (with WebP support)
            if (extension_loaded('gd') && function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
                $src = @imagecreatefromstring($binary);
                if ($src !== false) {
                    $origW = imagesx($src);
                    $origH = imagesy($src);

                    $targetW = $origW;
                    $targetH = $origH;
                    if ($origW > $maxWidth && $origW > 0) {
                        $targetW = $maxWidth;
                        $targetH = max(1, (int) round($origH * ($maxWidth / $origW)));
                    }

                    $dst = imagecreatetruecolor($targetW, $targetH);
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                    imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $transparent);

                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
                    imagedestroy($src);

                    $ok = @imagewebp($dst, $tmpOut, $quality);
                    imagedestroy($dst);

                    if ($ok) {
                        $webpBytes = @file_get_contents($tmpOut);
                        if ($webpBytes !== false && strlen($webpBytes) > 0) {
                            Storage::disk('public')->put($relativePath, $webpBytes);
                            return $relativePath;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fall through cleanly to fallback handler
        } finally {
            if (file_exists($tmpOut)) {
                @unlink($tmpOut);
            }
        }

        return null;
    }

    protected function detectRealMime(string $path): ?string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = @finfo_file($finfo, $path);
                @finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return strtolower($mime);
                }
            }
        }

        $info = @getimagesize($path);
        return is_array($info) && !empty($info['mime']) ? strtolower($info['mime']) : null;
    }
}
