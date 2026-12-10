<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    protected $fillable = ['user_id', 'profile_photo_path'];

    protected static function booted(): void
    {
        static::saved(function (UserProfile $profile) {
            if ($profile->user_id && ($user = User::find($profile->user_id))) {
                \App\Services\ForumSyncService::syncUser($user);
            }
        });
    }
}
