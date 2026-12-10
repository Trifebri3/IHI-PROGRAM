<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAnalyticsProfile extends Model
{
    protected $fillable = [
        'user_id',
        'cluster_label',
        'engagement_score',
        'sentiment_avg',
        'dropout_risk_prob',
        'explainable_factors',
        'primary_topic',
        'programs_count',
        'accepted_programs_count',
        'alumni_count',
        'events_count',
        'forum_posts_count',
        'forum_comments_count',
        'forum_reactions_count',
        'province',
        'city',
        'metadata_json',
        'computed_at',
    ];

    protected $casts = [
        'engagement_score' => 'float',
        'sentiment_avg' => 'float',
        'dropout_risk_prob' => 'float',
        'explainable_factors' => 'array',
        'metadata_json' => 'array',
        'computed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
