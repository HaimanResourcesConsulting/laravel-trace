<?php

namespace HRC\Trace;

use HRC\Trace\Http\TraceHttpClient;
use HRC\Trace\Http\TraceRequests;
use HRC\Trace\Listeners\RecordUser;
use HRC\Trace\Listeners\TraceJobs;
use HRC\Trace\Listeners\TraceMail;
use HRC\Trace\Listeners\TraceQueries;
use HRC\Trace\Support\Redactor;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class TraceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/trace.php', 'trace');

        $this->app->singleton(Redactor::class, fn ($app) => new Redactor((array) $app['config']->get('trace.redact', [])));
        $this->app->singleton(TraceJobs::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/trace.php' => config_path('trace.php')], 'trace-config');
        }

        if (! config('trace.enabled', true)) {
            return;
        }

        // First, so the ID is set before anything else runs and is on every
        // response, including error pages.
        $kernel = $this->app->make(Kernel::class);
        if (method_exists($kernel, 'prependMiddleware')) {
            $kernel->prependMiddleware(TraceRequests::class);
        }

        Event::listen(Authenticated::class, [RecordUser::class, 'handle']);
        if (class_exists('Laravel\\Sanctum\\Events\\TokenAuthenticated')) {
            Event::listen('Laravel\\Sanctum\\Events\\TokenAuthenticated', [RecordUser::class, 'handle']);
        }

        if (config('trace.http_client.enabled', true) && method_exists(Http::getFacadeRoot(), 'globalMiddleware')) {
            Http::globalMiddleware(new TraceHttpClient);
        }

        if (config('trace.jobs.enabled', true)) {
            Event::listen(JobProcessing::class, [TraceJobs::class, 'processing']);
            Event::listen(JobProcessed::class, [TraceJobs::class, 'processed']);
            Event::listen(JobFailed::class, [TraceJobs::class, 'failed']);
        }

        if (config('trace.mail.enabled', true)) {
            Event::listen(MessageSent::class, [TraceMail::class, 'handle']);
        }

        if (config('trace.queries.enabled', false)) {
            Event::listen(QueryExecuted::class, [TraceQueries::class, 'handle']);
        }
    }
}
