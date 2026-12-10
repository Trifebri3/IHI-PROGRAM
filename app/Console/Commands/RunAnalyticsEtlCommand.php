<?php

namespace App\Console\Commands;

use App\Services\IntelligentAnalyticsService;
use Illuminate\Console\Command;

class RunAnalyticsEtlCommand extends Command
{
    protected $signature = 'analytics:run-etl';

    protected $description = 'Menjalankan pipeline ETL & Engine Analisis Data Cerdas (AI/ML) Portal + Green Forum';

    public function handle(IntelligentAnalyticsService $analyticsService): int
    {
        $this->info('Memulai ETL Pipeline Analisis Data Cerdas...');
        $snapshot = $analyticsService->runEtlPipeline();

        $this->table(
            ['Snapshot ID', 'Versi Pipeline', 'Durasi (ms)', 'Total User', 'Korpus NLP', 'Status'],
            [[
                $snapshot->id,
                $snapshot->pipeline_version,
                $snapshot->execution_time_ms,
                $snapshot->overview_metrics['total_users'] ?? 0,
                $snapshot->sources_summary['nlp_corpus_size'] ?? 0,
                $snapshot->status,
            ]]
        );

        $this->info('ETL Pipeline selesai.');
        return self::SUCCESS;
    }
}
