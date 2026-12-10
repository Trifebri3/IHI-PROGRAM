<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizationService
{
    public const DESKTOP_MAX_WIDTH = 1920;
    public const MOBILE_MAX_WIDTH = 768;
    public const LOGO_MAX_WIDTH = 400;
    public const DEFAULT_QUALITY = 82; // 80-85% target
    public const MAX_BANNER_BYTES = 153600; // 150 KB
    public const MAX_LOGO_BYTES = 51200; // 50 KB

    /**
     * Simpan file upload banner ke disk 'public', auto-scale (Desktop <= 1920px, Mobile <= 768px),
     * konversi ke WebP kualitas 80-85%, dan pastikan ukuran <= 150 KB.
     */
    public static function storeOptimizedBanner(UploadedFile $file, string $directory, int $desktopMaxWidth = self::DESKTOP_MAX_WIDTH): string
    {
        return self::storeOptimizedImage($file, $directory, $desktopMaxWidth, true, self::MAX_BANNER_BYTES);
    }

    /**
     * Simpan file upload logo ke disk 'public' dengan auto-scale <= 400px & WebP <= 50 KB.
     */
    public static function storeOptimizedLogo(UploadedFile $file, string $directory): string
    {
        return self::storeOptimizedImage($file, $directory, self::LOGO_MAX_WIDTH, false, self::MAX_LOGO_BYTES);
    }

    /**
     * Validasi keamanan ketat & simpan foto profil yang sudah di-crop/resize ke WebP standar (<= 512px, <= 80 KB).
     * Mengembalikan path relatif jika valid, atau null jika file tidak valid/berbahaya.
     */
    public static function storeSafeProfilePicture(UploadedFile $file, string $directory = 'profiles'): ?string
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            return null;
        }

        // Validasi header biner gambar asli (mencegah file PHP/SVG/polyglot menyamar sebagai gambar)
        $info = @getimagesize($realPath);
        $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!$info || empty($info[0]) || empty($info[1]) || !in_array(strtolower((string) ($info['mime'] ?? '')), $allowedMimes, true)) {
            return null;
        }

        if (!self::canEncodeWebp()) {
            return null;
        }

        $directory = trim($directory, '/');
        $relativePath = "{$directory}/" . Str::uuid()->toString() . '.webp';
        $absolutePath = Storage::disk('public')->path($relativePath);
        self::ensureDirectoryExists(dirname($absolutePath));

        $ok = self::optimizeFileToWebp($realPath, $absolutePath, 512, self::DEFAULT_QUALITY, 81920);

        return $ok ? $relativePath : null;
    }

    private static function storeOptimizedImage(
        UploadedFile $file,
        string $directory,
        int $desktopMaxWidth,
        bool $generateMobileVariant,
        int $targetMaxBytes
    ): string {
        $directory = trim($directory, '/');

        if (!self::canEncodeWebp()) {
            return $file->store($directory, 'public');
        }

        $sourcePath = $file->getRealPath();
        if (!$sourcePath || !is_file($sourcePath)) {
            return $file->store($directory, 'public');
        }

        $baseName = Str::uuid()->toString();
        $desktopRelative = "{$directory}/{$baseName}.webp";
        $desktopAbsolute = Storage::disk('public')->path($desktopRelative);
        self::ensureDirectoryExists(dirname($desktopAbsolute));

        $ok = self::optimizeFileToWebp($sourcePath, $desktopAbsolute, $desktopMaxWidth, self::DEFAULT_QUALITY, $targetMaxBytes);
        if (!$ok) {
            return $file->store($directory, 'public');
        }

        if ($generateMobileVariant) {
            $mobileRelative = "{$directory}/{$baseName}-mobile.webp";
            $mobileAbsolute = Storage::disk('public')->path($mobileRelative);
            self::optimizeFileToWebp($sourcePath, $mobileAbsolute, self::MOBILE_MAX_WIDTH, self::DEFAULT_QUALITY, min($targetMaxBytes, 92160));
        }

        return $desktopRelative;
    }

    /**
     * Hapus file utama beserta varian -mobile.webp / .webp jika ada di disk 'public'.
     */
    public static function deleteWithVariants(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }

        $disk = Storage::disk('public');
        $disk->delete($relativePath);

        $mobileVariant = self::mobileVariantPath($relativePath);
        if ($mobileVariant !== $relativePath && $disk->exists($mobileVariant)) {
            $disk->delete($mobileVariant);
        }

        $webpSibling = self::webpSiblingPath($relativePath);
        if ($webpSibling !== $relativePath && $disk->exists($webpSibling)) {
            $disk->delete($webpSibling);
        }
    }

    public static function mobileVariantPath(string $relativePath): string
    {
        $info = pathinfo($relativePath);
        $dir = (!empty($info['dirname']) && $info['dirname'] !== '.') ? $info['dirname'] . '/' : '';
        return $dir . $info['filename'] . '-mobile.webp';
    }

    public static function webpSiblingPath(string $relativePath): string
    {
        $info = pathinfo($relativePath);
        $dir = (!empty($info['dirname']) && $info['dirname'] !== '.') ? $info['dirname'] . '/' : '';
        return $dir . $info['filename'] . '.webp';
    }

    /**
     * Resolve URL Desktop + Mobile WebP untuk asset di storage 'public'.
     */
    public static function resolveResponsiveStorageUrls(?string $relativePath): array
    {
        if (empty($relativePath)) {
            return ['desktop' => null, 'mobile' => null, 'fallback' => null];
        }

        $disk = Storage::disk('public');
        $webpPath = self::webpSiblingPath($relativePath);
        $mobilePath = self::mobileVariantPath($relativePath);

        $desktopPath = $disk->exists($webpPath) ? $webpPath : $relativePath;
        $mobileResolved = $disk->exists($mobilePath) ? $mobilePath : $desktopPath;

        return [
            'desktop'  => asset('storage/' . ltrim($desktopPath, '/')),
            'mobile'   => asset('storage/' . ltrim($mobileResolved, '/')),
            'fallback' => asset('storage/' . ltrim($relativePath, '/')),
        ];
    }

    public static function canEncodeWebp(): bool
    {
        return (extension_loaded('gd') && function_exists('imagewebp')) || extension_loaded('imagick');
    }

    /**
     * Resize proporsional (tanpa upscale) dan simpan ke WebP dengan batas ukuran byte target.
     */
    public static function optimizeFileToWebp(
        string $sourcePath,
        string $destPath,
        int $maxWidth = self::DESKTOP_MAX_WIDTH,
        int $quality = self::DEFAULT_QUALITY,
        int $targetMaxBytes = self::MAX_BANNER_BYTES
    ): bool {
        if (!is_file($sourcePath)) {
            return false;
        }

        self::ensureDirectoryExists(dirname($destPath));

        try {
            if (extension_loaded('gd') && function_exists('imagewebp')) {
                return self::optimizeWithGd($sourcePath, $destPath, $maxWidth, $quality, $targetMaxBytes);
            }

            if (extension_loaded('imagick')) {
                return self::optimizeWithImagick($sourcePath, $destPath, $maxWidth, $quality, $targetMaxBytes);
            }
        } catch (\Throwable $e) {
            Log::warning('Image optimization failed: ' . $e->getMessage());
        }

        return false;
    }

    private static function optimizeWithGd(
        string $sourcePath,
        string $destPath,
        int $maxWidth,
        int $quality,
        int $targetMaxBytes
    ): bool {
        $info = @getimagesize($sourcePath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return false;
        }

        $origWidth = (int) $info[0];
        $origHeight = (int) $info[1];
        $mime = $info['mime'] ?? '';

        $src = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png'               => @imagecreatefrompng($sourcePath),
            'image/webp'              => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            'image/gif'               => @imagecreatefromgif($sourcePath),
            default                   => false,
        };

        if (!$src) {
            return false;
        }

        // Perbaiki orientasi EXIF pada foto JPEG dari kamera/HP
        if (in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            if (!empty($exif['Orientation'])) {
                $src = match ((int) $exif['Orientation']) {
                    3 => imagerotate($src, 180, 0) ?: $src,
                    6 => imagerotate($src, -90, 0) ?: $src,
                    8 => imagerotate($src, 90, 0) ?: $src,
                    default => $src,
                };
                $origWidth = imagesx($src);
                $origHeight = imagesy($src);
            }
        }

        $currentWidth = min($origWidth, $maxWidth);
        $currentHeight = max(1, (int) round($origHeight * ($currentWidth / $origWidth)));

        $qualitySteps = [$quality, 76, 68, 60, 52];
        $success = false;

        foreach ($qualitySteps as $stepIndex => $q) {
            // Jika masih > targetMaxBytes pada iterasi akhir, turunkan sedikit lebarnya agar tetap di bawah 150 KB
            $scaleFactor = match ($stepIndex) {
                3 => 0.85,
                4 => 0.72,
                default => 1.0,
            };

            $targetW = max(320, (int) round($currentWidth * $scaleFactor));
            $targetW = min($targetW, $origWidth);
            $targetH = max(1, (int) round($origHeight * ($targetW / $origWidth)));

            $canvas = imagecreatetruecolor($targetW, $targetH);
            if (!$canvas) {
                continue;
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);

            imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origWidth, $origHeight);
            $written = @imagewebp($canvas, $destPath, $q);
            imagedestroy($canvas);

            if ($written && is_file($destPath)) {
                $success = true;
                clearstatcache(true, $destPath);
                if (filesize($destPath) <= $targetMaxBytes) {
                    break;
                }
            }
        }

        imagedestroy($src);

        return $success && is_file($destPath);
    }

    private static function optimizeWithImagick(
        string $sourcePath,
        string $destPath,
        int $maxWidth,
        int $quality,
        int $targetMaxBytes
    ): bool {
        $imagick = new \Imagick($sourcePath);
        $imagick->autoOrient();
        $origWidth = $imagick->getImageWidth();

        if ($origWidth > $maxWidth) {
            $imagick->resizeImage($maxWidth, 0, \Imagick::FILTER_LANCZOS, 1, false);
        }

        $imagick->stripImage();
        $imagick->setImageFormat('webp');

        foreach ([$quality, 76, 68, 60] as $q) {
            $imagick->setImageCompressionQuality($q);
            $imagick->writeImage($destPath);
            clearstatcache(true, $destPath);
            if (is_file($destPath) && filesize($destPath) <= $targetMaxBytes) {
                break;
            }
        }

        $imagick->clear();
        $imagick->destroy();

        return is_file($destPath);
    }

    private static function ensureDirectoryExists(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
}
