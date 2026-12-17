<?php

namespace HRC\Trace\Tests\Feature;

use HRC\Trace\Logging\UseJsonFormatter;
use HRC\Trace\Tests\TestCase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use RuntimeException;

class OptionalTracesTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('mail.default', 'array');
        $app['config']->set('trace.queries.enabled', true);
        $app['config']->set('trace.queries.slow_ms', 0);
    }

    protected function defineRoutes($router): void
    {
        Route::get('/call-out', function () {
            Http::get('https://api.example.com/v1/rates?key=secret');

            return 'ok';
        });
    }

    public function test_outgoing_calls_pass_the_request_id_on_and_are_logged_without_the_query(): void
    {
        Http::fake(['api.example.com/*' => Http::response(['ok' => true], 200)]);

        $id = $this->get('/call-out')->headers->get('X-Request-Id');

        Http::assertSent(fn ($request) => $request->header('X-Request-Id') === [$id]);
        $record = $this->assertLogged('HTTP out GET api.example.com/v1/rates 200');
        $this->assertSame('/v1/rates', $record->context['path']);
        $this->assertStringNotContainsString('secret', json_encode($record->context));
        $this->assertSame($id, $record->extra['request_id']);
    }

    public function test_failing_outgoing_calls_log_as_warnings(): void
    {
        Http::fake(['api.example.com/*' => Http::response('down', 503)]);

        $this->get('/call-out');

        $this->assertSame('WARNING', $this->assertLogged('HTTP out GET api.example.com/v1/rates 503')->level->getName());
    }

    public function test_jobs_are_logged_with_the_request_id_that_dispatched_them(): void
    {
        Context::add('request_id', 'req-12345678');

        TracedJob::dispatch();

        $record = $this->assertLogged('Job TracedJob done');
        $this->assertSame('req-12345678', $record->extra['request_id']);
        $this->assertSame(1, $record->context['attempt']);
    }

    public function test_failed_jobs_are_logged_as_errors(): void
    {
        try {
            FailingJob::dispatch();
        } catch (RuntimeException) {
            // The sync queue rethrows.
        }

        $record = $this->assertLogged('Job FailingJob failed');
        $this->assertSame('ERROR', $record->level->getName());
        $this->assertStringContainsString('Card declined', $record->context['error']);
    }

    public function test_mail_is_logged_with_masked_addresses(): void
    {
        Mail::raw('Your code is 123456', fn ($message) => $message->to('ada@example.com')->cc('kofi@example.org')->subject('Your sign-in code'));

        $record = $this->assertLogged('Mail sent');
        $this->assertSame(['a***@example.com', 'k***@example.org'], $record->context['to']);
        $this->assertSame(2, $record->context['recipients']);
        $this->assertStringNotContainsString('123456', json_encode($record->context));
    }

    public function test_slow_queries_are_logged_without_bindings(): void
    {
        DB::select('select ? as secret', ['hunter2']);

        $record = $this->assertLogged('Slow query');
        $this->assertSame('select ? as secret', $record->context['sql']);
        $this->assertArrayNotHasKey('bindings', $record->context);
    }

    public function test_the_json_formatter_writes_one_object_per_line(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'trace');
        config(['logging.channels.json' => ['driver' => 'single', 'path' => $path, 'tap' => [UseJsonFormatter::class]]]);
        Context::add('request_id', 'req-12345678');

        Log::channel('json')->info('Hello', ['n' => 1]);

        $line = json_decode(trim((string) file_get_contents($path)), true);
        @unlink($path);
        $this->assertSame('Hello', $line['message']);
        $this->assertSame(1, $line['context']['n']);
        $this->assertSame('req-12345678', $line['extra']['request_id']);
    }
}

class TracedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void {}
}

class FailingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void
    {
        throw new RuntimeException('Card declined');
    }
}
