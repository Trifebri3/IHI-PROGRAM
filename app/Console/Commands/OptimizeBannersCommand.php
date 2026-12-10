<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OptimizeBannersCommand extends Command
{
    protected $signature = 'images:optimize-banners';
    protected $description = 'Auto-scale (Desktop <=1920px, Mobile <=768px) dan kompres banner ke WebP (<150 KB)';

    public function handle(): int
    {
        if (!ImageOptimizationService::canEncodeWebp()) {
            $this->error('Ekstensi PHP GD WebP atau Imagick tidak tersedia.');
            return self::FAILURE;
        }

        // 1. Optimalkan banner statis di public/images/banner1.png
        $staticBanner = public_path('images/banner1.png');
        if (is_file($staticBanner)) {
            $beforeKb = round(filesize($staticBanner) / 1024, 1);
            $desktopOut = public_path('images/banner1.webp');
            $mobileOut = public_path('images/banner1-mobile.webp');

            ImageOptimizationService::optimizeFileToWebp($staticBanner, $desktopOut, 1269, 82, 153600);
            ImageOptimizationService::optimizeFileToWebp($staticBanner, $mobileOut, 768, 82, 92160);

            $dKb = is_file($desktopOut) ? round(filesize($desktopOut) / 1024, 1) : 0;
            $mKb = is_file($mobileOut) ? round(filesize($mobileOut) / 1024, 1) : 0;
            $this->info("Static banner1.png ({$beforeKb} KB) -> banner1.webp ({$dKb} KB), banner1-mobile.webp ({$mKb} KB)");
        }

        // 2. Optimalkan seluruh banner existing di storage/app/public
        $disk = Storage::disk('public');
        $directories = ['programs/banners', 'event_banners', 'public_highlights', 'announcements'];
        $optimizedCount = 0;

        foreach ($directories as $dir) {
            if (!$disk->exists($dir)) {
                continue;
            }

            foreach ($disk->files($dir) as $relativePath) {
                if (str_ends_with(strtolower($relativePath), '-mobile.webp')) {
                    continue;
                }

                $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    continue;
                }

                $sourceAbs = $disk->path($relativePath);
                $desktopRel = ImageOptimizationService::webpSiblingPath($relativePath);
                $mobileRel = ImageOptimizationService::mobileVariantPath($relativePath);

                $desktopAbs = $disk->path($desktopRel);
                $mobileAbs = $disk->path($mobileRel);

                $maxW = $dir === 'programs/banners' ? 1200 : ImageOptimizationService::DESKTOP_MAX_WIDTH;
                ImageOptimizationService::optimizeFileToWebp($sourceAbs, $desktopAbs, $maxW, 82, ImageOptimizationService::MAX_BANNER_BYTES);
                ImageOptimizationService::optimizeFileToWebp($sourceAbs, $mobileAbs, ImageOptimizationService::MOBILE_MAX_WIDTH, 82, 92160);
                $optimizedCount++;
            }
        }

        $this->info("Selesai mengoptimalkan {$optimizedCount} aset banner di storage publik.");
        return self::SUCCESS;
    }
}
