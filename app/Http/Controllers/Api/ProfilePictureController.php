<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserProfile;
use App\Services\ImageOptimizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProfilePictureController extends Controller
{
    /**
     * POST /api/v1/users/profile-picture
     * Terima unggahan foto profil (hasil crop/rotasi atau file gambar standar),
     * lakukan validasi keamanan ketat, kompresi otomatis ke WebP, dan perbarui
     * kolom users.profile_picture_url serta user_profiles.profile_photo_path.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $file = $request->file('profile_picture') ?? $request->file('profile_photo') ?? $request->file('file');
        if (!$file) {
            return response()->json([
                'status' => 'error',
                'message' => 'Berkas foto profil wajib diunggah.',
                'errors' => ['profile_picture' => ['Berkas foto profil wajib dipilih.']],
            ], 422);
        }

        $validator = Validator::make(
            ['profile_picture' => $file],
            [
                'profile_picture' => ['required', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
            ],
            [
                'profile_picture.max' => 'Ukuran foto maksimal 2 MB.',
                'profile_picture.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        // Proteksi tambahan terhadap ekstensi ganda berbahaya (misal: shell.php.jpg atau script.phtml)
        $originalName = strtolower((string) $file->getClientOriginalName());
        if (preg_match('/\.(php\d*|phtml|phar|exe|sh|js|html?|svg)(\.|$)/i', $originalName)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nama berkas mengandung ekstensi berbahaya dan ditolak.',
            ], 422);
        }

        // Re-encode murni ke WebP terkompresi (membuang EXIF & mencegah polyglot payload)
        $storedPath = ImageOptimizationService::storeSafeProfilePicture($file, 'profiles');
        if (!$storedPath) {
            return response()->json([
                'status' => 'error',
                'message' => 'Berkas gambar tidak valid atau rusak. Gunakan JPG, PNG, atau WEBP asli.',
            ], 422);
        }

        $publicUrl = asset('storage/' . ltrim($storedPath, '/'));

        DB::transaction(function () use ($user, $storedPath, $publicUrl) {
            $existingProfile = UserProfile::where('user_id', $user->id)->first();
            if ($existingProfile && !empty($existingProfile->profile_photo_path)) {
                ImageOptimizationService::deleteWithVariants($existingProfile->profile_photo_path);
            }

            UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                ['profile_photo_path' => $storedPath]
            );

            $user->update([
                'profile_picture_url' => $publicUrl,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Foto profil berhasil diperbarui dan dikompres ke WebP.',
            'data' => [
                'profile_picture_url' => $publicUrl,
                'profile_photo_path' => $storedPath,
            ],
        ], 200);
    }
}
