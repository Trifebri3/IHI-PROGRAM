<?php

use App\Models\Event;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Event::whereNull('slug')->orWhere('slug', '')->get()->each(function (Event $event) {
            $base = Str::slug($event->title) ?: 'event-' . $event->id;
            $slug = $base;
            $counter = 2;
            while (Event::where('slug', $slug)->where('id', '!=', $event->id)->exists()) {
                $slug = $base . '-' . $counter++;
            }
            $event->forceFill(['slug' => $slug])->saveQuietly();
        });
    }

    public function down(): void
    {
        // Tidak menghapus slug yang sudah dibuat
    }
};
