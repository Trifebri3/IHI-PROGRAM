<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsEtlSnapshot extends Model
{
    protected $fillable = [
        'pipeline_version',
        'status',
        'triggered_by',
        'execution_time_ms',
        'sources_summary',
        'overview_metrics',
        'sentiment_analysis',
        'trend_classification',
        'participation_clusters',
        'activity_telemetry',
        'decision_insights',
    ];

    protected $casts = [
        'sources_summary' => 'array',
        'overview_metrics' => 'array',
        'sentiment_analysis' => 'array',
        'trend_classification' => 'array',
        'participation_clusters' => 'array',
        'activity_telemetry' => 'array',
        'decision_insights' => 'array',
    ];
}
