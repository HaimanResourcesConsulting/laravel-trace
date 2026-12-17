<?php

namespace HRC\Trace\Listeners;

use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Log;

/**
 * Logs each queued job that runs and each that fails. A job carries the
 * request ID of the request that dispatched it, through Laravel's Context.
 */
class TraceJobs
{
    /** @var array<string, int> start times by job ID */
    private array $started = [];

    public function processing(JobProcessing $event): void
    {
        $this->started[$this->key($event->job)] = hrtime(true);
    }

    public function processed(JobProcessed $event): void
    {
        $context = $this->describe($event->job, $event->connectionName);
        Log::log((string) config('trace.jobs.level', 'info'), "Job {$context['job']} done ({$context['duration_ms']} ms)", $context);
    }

    public function failed(JobFailed $event): void
    {
        $context = [
            ...$this->describe($event->job, $event->connectionName),
            'error' => $event->exception::class.': '.$event->exception->getMessage(),
        ];
        Log::error("Job {$context['job']} failed", $context);
    }

    /** @return array{job: string, queue: ?string, connection: string, attempt: int, duration_ms: ?float} */
    private function describe(object $job, string $connection): array
    {
        $key = $this->key($job);
        $started = $this->started[$key] ?? null;
        unset($this->started[$key]);

        return [
            'job' => class_basename($job->resolveName()),
            'queue' => $job->getQueue(),
            'connection' => $connection,
            'attempt' => $job->attempts(),
            'duration_ms' => $started !== null ? round((hrtime(true) - $started) / 1e6, 1) : null,
        ];
    }

    private function key(object $job): string
    {
        return (string) ($job->getJobId() ?? spl_object_id($job));
    }
}
