<?php

namespace HRC\Trace\Listeners;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Log;

/** Logs database queries slower than trace.queries.slow_ms. */
class TraceQueries
{
    public function handle(QueryExecuted $query): void
    {
        if ($query->time < (float) config('trace.queries.slow_ms', 500)) {
            return;
        }

        $context = array_filter([
            'sql' => $query->sql,
            'bindings' => config('trace.queries.bindings', false) ? $query->bindings : null,
            'duration_ms' => $query->time,
            'connection' => $query->connectionName,
        ], fn ($value) => $value !== null);

        Log::log((string) config('trace.queries.level', 'warning'), "Slow query ({$query->time} ms)", $context);
    }
}
