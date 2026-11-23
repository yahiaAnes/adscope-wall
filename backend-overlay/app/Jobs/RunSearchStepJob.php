<?php

namespace App\Jobs;

use App\Models\SearchStep;
use App\Services\SearchOrchestrator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunSearchStepJob implements ShouldQueue
{
    use Queueable;

    // أقل من DB_QUEUE_RETRY_AFTER حتى لا يُعاد التقاط الـ Job وهو لا يزال يعمل
    public int $timeout = 1200;

    public int $tries = 1;

    public function __construct(public int $stepId)
    {
    }

    public function handle(SearchOrchestrator $orchestrator): void
    {
        $step = SearchStep::with('search')->find($this->stepId);
        if ($step) {
            $orchestrator->runStep($step);
        }
    }

    public function failed(?Throwable $e): void
    {
        $step = SearchStep::with('search')->find($this->stepId);
        if (! $step) {
            return;
        }
        $step->update(['status' => 'failed', 'error' => 'توقّف التنفيذ بشكل غير متوقع.', 'finished_at' => now()]);
        $step->search->refreshStatus();
    }
}
