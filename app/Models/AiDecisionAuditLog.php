<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDecisionAuditLog extends Model
{
    protected $fillable = [
        'admin_user_id',
        'snapshot_id',
        'question',
        'answer',
        'evidence_json',
        'engine_mode',
        'latency_ms',
    ];

    protected $casts = [
        'evidence_json' => 'array',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}
