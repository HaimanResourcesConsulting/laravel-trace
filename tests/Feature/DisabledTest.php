<?php

namespace HRC\Trace\Tests\Feature;

use HRC\Trace\Support\Redactor;
use HRC\Trace\Tests\TestCase;
use Illuminate\Support\Facades\Route;

class DisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('trace.enabled', false);
    }

    protected function defineRoutes($router): void
    {
        Route::get('/hello', fn () => 'hi');
    }

    public function test_nothing_is_added_when_tracing_is_off(): void
    {
        $this->get('/hello')->assertOk()->assertHeaderMissing('X-Request-Id');

        $this->assertNull($this->log('GET /hello'));
    }

    public function test_emails_are_masked(): void
    {
        $this->assertSame('a***@example.com', Redactor::maskEmail('ada@example.com'));
        $this->assertSame('***', Redactor::maskEmail('not-an-email'));
    }
}
