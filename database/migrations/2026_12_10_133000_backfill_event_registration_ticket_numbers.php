<?php

use App\Models\EventRegistration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        EventRegistration::whereNull('ticket_number')
            ->orWhere('ticket_number', '')
            ->get()
            ->each(function (EventRegistration $reg) {
                do {
                    $ticket = 'IHI-EVT-' . strtoupper(Str::random(8));
                } while (EventRegistration::where('ticket_number', $ticket)->exists());

                $reg->forceFill(['ticket_number' => $ticket])->saveQuietly();
            });
    }

    public function down(): void
    {
        // Tidak menghapus ticket_number yang sudah dibuat
    }
};
