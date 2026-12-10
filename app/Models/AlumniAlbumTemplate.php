<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniAlbumTemplate extends Model
{
    protected $fillable = [
        'name',
        'created_by',
        'paper_size',
        'columns',
        'rows_per_page',
        'bg_color',
        'accent_color',
        'header_title',
        'header_subtitle',
        'layout_config',
        'is_default',
    ];

    protected $casts = [
        'layout_config' => 'array',
        'is_default' => 'boolean',
        'columns' => 'integer',
        'rows_per_page' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function defaultLayoutConfig(): array
    {
        return [
            'card_style' => 'modern', // modern, classic, minimal
            'card_radius' => 20,
            'photo_shape' => 'rounded', // circle, rounded, square
            'font_scale' => 100,
            'show_photo' => true,
            'show_nia' => true,
            'show_program' => true,
            'show_predikat' => true,
            'show_bio' => true,
            'show_verified_badge' => true,
            'element_order' => ['photo', 'name', 'nia', 'program', 'predikat', 'bio'],
        ];
    }
}
