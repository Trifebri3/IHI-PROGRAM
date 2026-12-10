<?php

namespace Tests\Feature;

use App\Models\User;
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

        $this->assertLessThanOrEqual(1920, $desktopSize[0]);
        $this->assertSame('image/webp', $desktopSize['mime']);
        $this->assertLessThanOrEqual(768, $mobileSize[0]);
        $this->assertSame('image/webp', $mobileSize['mime']);
        $this->assertLessThanOrEqual(153600, filesize($desktopAbs));
        $this->assertLessThanOrEqual(153600, filesize($mobileAbs));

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

    private function makeAvatarPng(string $filename = 'avatar.png', int $width = 900, int $height = 900): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'prof_') . '.png';
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 16, 185, 129);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        imagepng($img, $tmp);
        imagedestroy($img);

        return new UploadedFile($tmp, $filename, 'image/png', null, true);
    }

    public function test_guest_cannot_upload_profile_picture_via_api(): void
    {
        $this->postJson('/api/v1/users/profile-picture', [])->assertStatus(401);
    }

    public function test_authenticated_sanctum_user_can_upload_webp_compressed_profile_picture_and_updates_db(): void
    {
        if (!ImageOptimizationService::canEncodeWebp()) {
            $this->markTestSkipped('GD WebP / Imagick tidak tersedia.');
        }

        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;
        $file = $this->makeAvatarPng('cropped-avatar.png', 900, 900);

        $response = $this->withToken($token)->postJson('/api/v1/users/profile-picture', [
            'profile_picture' => $file,
        ]);

        $response->assertOk()->assertJsonPath('status', 'success');

        $storedPath = $response->json('data.profile_photo_path');
        $storedUrl = $response->json('data.profile_picture_url');

        $this->assertStringEndsWith('.webp', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $size = getimagesize(Storage::disk('public')->path($storedPath));
        $this->assertLessThanOrEqual(512, $size[0]);
        $this->assertSame('image/webp', $size['mime']);

        $freshUser = $user->fresh('profile');
        $this->assertSame($storedUrl, $freshUser->profile_picture_url);
        $this->assertSame($storedPath, $freshUser->profile->profile_photo_path);
    }

    public function test_security_rejects_php_polyglot_svg_and_double_extension_uploads(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('sec-token')->plainTextToken;

        $fakeJpg = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "fake-image-payload"; ?>');
        $this->withToken($token)
            ->postJson('/api/v1/users/profile-picture', ['profile_picture' => $fakeJpg])
            ->assertStatus(422);

        $doubleExt = $this->makeAvatarPng('exploit.php.png', 400, 400);
        $this->withToken($token)
            ->postJson('/api/v1/users/profile-picture', ['profile_picture' => $doubleExt])
            ->assertStatus(422);

        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $this->withToken($token)
            ->postJson('/api/v1/users/profile-picture', ['profile_picture' => $svg])
            ->assertStatus(422);

        $oversize = UploadedFile::fake()->create('huge.png', 2049, 'image/png');
        $this->withToken($token)
            ->postJson('/api/v1/users/profile-picture', ['profile_picture' => $oversize])
            ->assertStatus(422);

        $this->assertNull($user->fresh()->profile_picture_url);
    }

    public function test_profile_page_renders_cropper_modal_with_preview_rotate_and_validation(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertOk();
        $response->assertSee('cropperjs', false);
        $response->assertSee('ihi-profile-cropper-modal', false);
        $response->assertSee('ihi-cropper-live-preview', false);
        $response->assertSee('Putar Kiri', false);
        $response->assertSee('Putar Kanan', false);
    }
}
