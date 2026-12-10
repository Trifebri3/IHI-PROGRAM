<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model
{
    protected $fillable = [
        'user_id', 'event_id', 'form_values', 'attended_at',
        'guest_name', 'guest_email', 'guest_phone', 'ticket_number',
        'ticket_tier', 'payment_status', 'total_amount', 'payment_reference',
        'payment_proof_path', 'payment_submitted_at', 'payment_rejection_note',
        'paid_at', 'wa_sent_at', 'email_sent_at', 'invitation_sent_at',
        'attendance_form_values', 'is_eligible_for_certificate',
        'certificate_token', 'certificate_shared_at', 'certificate_redeemed_at'
    ];

    protected $casts = [
        'form_values' => 'array',
        'attendance_form_values' => 'array',
        'attended_at' => 'datetime',
        'payment_submitted_at' => 'datetime',
        'paid_at' => 'datetime',
        'wa_sent_at' => 'datetime',
        'email_sent_at' => 'datetime',
        'invitation_sent_at' => 'datetime',
        'certificate_shared_at' => 'datetime',
        'certificate_redeemed_at' => 'datetime',
        'is_eligible_for_certificate' => 'boolean',
        'total_amount' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
