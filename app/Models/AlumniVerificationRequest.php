<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniVerificationRequest extends Model
{
    protected $fillable = [
        'user_id',
        'alumni_program_id',
        'legacy_program_name',
        'legacy_year',
        'certificate_scan_path',
        'notes',
        'status', // pending, approved, rejected, revision
        'admin_notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function alumniProgram(): BelongsTo
    {
        return $this->belongsTo(AlumniProgram::class);
    }
}
