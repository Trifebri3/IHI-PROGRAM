<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\UserProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->load('profile');

        if ($user->hasRole('Super Admin')) {
            return view('profile.edit_superadmin', compact('user'));
        } elseif ($user->hasRole('Admin Program')) {
            return view('profile.edit_adminprogram', compact('user'));
        }

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Update the user's profile information (termasuk foto profil untuk Admin Program & Super Admin).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = $user->hasRole(['Super Admin', 'Admin Program']) ? now() : null;
        }

        $user->save();

        // Penanganan unggah foto profil
        if ($request->hasFile('profile_photo')) {
            $path = \App\Services\ImageOptimizationService::storeSafeProfilePicture($request->file('profile_photo'), 'profiles');
            if ($path) {
                $existingProfile = UserProfile::where('user_id', $user->id)->first();
                if ($existingProfile && $existingProfile->profile_photo_path) {
                    \App\Services\ImageOptimizationService::deleteWithVariants($existingProfile->profile_photo_path);
                }

                UserProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    ['profile_photo_path' => $path]
                );

                $user->update([
                    'profile_picture_url' => asset('storage/' . ltrim($path, '/')),
                ]);
            }
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
