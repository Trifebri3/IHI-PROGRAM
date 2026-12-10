<?php

namespace Tests\Feature;

use App\Services\ImageOptimizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_auto_scaling_and_webp_compression_under_150kb(): void
    {
        if (!ImageOptimizationService::canEncodeWebp()) {
            $this->markTestSkipped('GD WebP / Imagick tidak tersedia.');
        }

        Storage::fake('public');

        // Buat gambar besar 2400x800 (melebihi batas desktop 1920px) dengan variasi warna
        $tmpPng = tempnam(sys_get_temp_dir(), 'banner_test_') . '.png';
        $img = imagecreatetruecolor(2400, 800);
        for ($y = 0; $y < 800; $y += 8) {
            $color = imagecolorallocate($img, ($y * 3) % 255, 140, 255 - ($y % 255));
            imagefilledrectangle($img, 0, $y, 2400, $y + 8, $color);
        }
        imagepng($img, $tmpPng);
        imagedestroy($img);

        $uploaded = new UploadedFile($tmpPng, 'hero-wide.png', 'image/png', null, true);

        $desktopRel = ImageOptimizationService::storeOptimizedBanner($uploaded, 'programs/banners');
        $mobileRel = ImageOptimizationService::mobileVariantPath($desktopRel);

        Storage::disk('public')->assertExists($desktopRel);
        Storage::disk('public')->assertExists($mobileRel);

        $desktopAbs = Storage::disk('public')->path($desktopRel);
        $mobileAbs = Storage::disk('public')->path($mobileRel);

        $desktopSize = getimagesize($desktopAbs);
        $mobileSize = getimagesize($mobileAbs);

        // Pastikan auto-scale: Desktop <= 1920px, Mobile <= 768px, format WebP
        $this->assertLessThanOrEqual(1920, $desktopSize[0]);
        $this->assertSame('image/webp', $desktopSize['mime']);
        $this->assertLessThanOrEqual(768, $mobileSize[0]);
        $this->assertSame('image/webp', $mobileSize['mime']);

        // Pastikan ukuran berkas <= 150 KB
        $this->assertLessThanOrEqual(153600, filesize($desktopAbs));
        $this->assertLessThanOrEqual(153600, filesize($mobileAbs));

        // Pastikan deleteWithVariants menghapus kedua file
        ImageOptimizationService::deleteWithVariants($desktopRel);
        Storage::disk('public')->assertMissing($desktopRel);
        Storage::disk('public')->assertMissing($mobileRel);

        @unlink($tmpPng);
    }

    public function test_welcome_page_renders_responsive_webp_hero_with_anti_cls_and_preload(): void
    {
        $this->withoutVite();

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('<picture>', false);
        $response->assertSee('banner1.webp', false);
        $response->assertSee('banner1-mobile.webp', false);
        $response->assertSee('fetchpriority="high"', false);
        $response->assertSee('width="1269"', false);
        $response->assertSee('height="1240"', false);
        $response->assertSee('rel="preload" as="image"', false);
    }
}
