<?php

namespace App\Models;

use App\Services\CareClientService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GtuConsultation extends Model
{
    protected $table = 'gtu_consultations';

    protected $fillable = [
        'program_id',
        'user_id',
        'subject',
        'question',
        'reply',
        'status',
        'answered_at'
    ];

    protected $casts = [
        'answered_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (GtuConsultation $gtu) {
            if (app()->runningUnitTests()) {
                return;
            }
            try {
                $gtu->loadMissing(['user:id,name,email', 'program:id,name']);
                CareClientService::submitTicket([
                    'source' => 'program',
                    'service_type' => 'consultation',
                    'subject' => $gtu->subject ?? 'Konsultasi GTU Program',
                    'description' => (string) ($gtu->question ?? ''),
                    'user' => [
                        'external_id' => $gtu->user_id ? ('PRG-' . $gtu->user_id) : null,
                        'name' => $gtu->user?->name ?? 'Peserta Program',
                        'email' => $gtu->user?->email ?? null,
                    ],
                    'context' => [
                        'platform' => 'Portal Program',
                        'legacy_gtu_id' => $gtu->id,
                        'program_id' => $gtu->program_id,
                        'program_name' => $gtu->program?->name ?? null,
                    ],
                ]);
            } catch (\Throwable $e) {
            }
        });
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
