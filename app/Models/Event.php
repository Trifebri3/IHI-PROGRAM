<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $fillable = [
        'created_by', 'title', 'event_category', 'event_mode', 'slug', 'description', 'form_schema', 'location', 'online_meeting_link', 'event_date', 'event_time',
        'quota', 'ticket_price', 'ticket_tiers', 'banner_path', 'attendance_token', 'certificate_template_path',
        'is_attendance_open', 'is_certificate_open', 'certificate_redeem_mode', 'certificate_redeem_token',
        'registration_type', 'status', 'external_link', 'attendance_form_schema',
        'certificate_link', 'auto_share_certificate', 'whatsapp_notification_enabled', 'email_notification_enabled',
        'payment_instructions', 'invitation_subject', 'invitation_body', 'bank_name', 'bank_account_number', 'bank_account_name',
        'attendance_method', 'attendance_require_ticket'
    ];

    // WAJIB: Casting otomatis format teks blob menjadi array
    protected $casts = [
        'form_schema' => 'array',
        'attendance_form_schema' => 'array',
        'ticket_tiers' => 'array',
        'attendance_require_ticket' => 'boolean',
        'is_attendance_open' => 'boolean',
        'is_certificate_open' => 'boolean',
        'auto_share_certificate' => 'boolean',
        'whatsapp_notification_enabled' => 'boolean',
        'email_notification_enabled' => 'boolean',
        'ticket_price' => 'integer',
        'quota' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Event $event) {
            if (empty($event->slug) && !empty($event->title)) {
                $base = Str::slug($event->title) ?: 'event';
                $slug = $base;
                $counter = 2;
                while (static::where('slug', $slug)->when($event->id, fn ($q) => $q->where('id', '!=', $event->id))->exists()) {
                    $slug = $base . '-' . $counter++;
                }
                $event->slug = $slug;
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function activeRegistrationsCount(): int
    {
        return $this->registrations()
            ->where('payment_status', '!=', 'cancelled')
            ->count();
    }

    public function remainingQuota(): int
    {
        return max(0, (int) $this->quota - $this->activeRegistrationsCount());
    }

    public function isSoldOut(): bool
    {
        return $this->remainingQuota() <= 0;
    }
}
