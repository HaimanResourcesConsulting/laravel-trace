<?php

namespace HRC\Trace\Tests\Feature;

use HRC\Trace\Tests\TestCase;
use HRC\Trace\Trace;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;

class RequestTracingTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        Route::get('/hello', function () {
            Log::info('Inside the request');

            return response()->json(['id' => Trace::id()]);
        })->name('hello');
        Route::get('/boom', fn () => throw new RuntimeException('Boom'));
        Route::get('/up', fn () => 'ok');
    }

    public function test_every_response_has_a_request_id_and_every_log_line_carries_it(): void
    {
        $response = $this->getJson('/hello')->assertOk();

        $id = $response->headers->get('X-Request-Id');
        $this->assertMatchesRegularExpression('/^[0-9a-z]{26}$/', $id);
        $this->assertSame($id, $response->json('id'));

        $this->assertSame($id, $this->assertLogged('Inside the request')->extra['request_id'] ?? null);
    }

    public function test_one_line_per_request_with_route_status_and_duration(): void
    {
        $this->getJson('/hello')->assertOk();

        $record = $this->assertLogged('GET /hello 200');
        $this->assertSame('INFO', $record->level->getName());
        $this->assertSame('hello', $record->context['route']);
        $this->assertSame(200, $record->context['status']);
        $this->assertIsFloat($record->context['duration_ms']);
        $this->assertNotEmpty($record->extra['request_id']);
    }

    public function test_a_valid_incoming_id_is_kept_and_an_unsafe_one_is_replaced(): void
    {
        $this->getJson('/hello', ['X-Request-Id' => 'app-7f3a2c91'])
            ->assertHeader('X-Request-Id', 'app-7f3a2c91');

        $replaced = $this->getJson('/hello', ['X-Request-Id' => "bad\nid <script>"])
            ->headers->get('X-Request-Id');
        $this->assertMatchesRegularExpression('/^[0-9a-z]{26}$/', $replaced);
    }

    public function test_incoming_ids_can_be_ignored(): void
    {
        config(['trace.trust_incoming_id' => false]);

        $id = $this->getJson('/hello', ['X-Request-Id' => 'app-7f3a2c91'])->headers->get('X-Request-Id');
        $this->assertNotSame('app-7f3a2c91', $id);
    }

    public function test_sensitive_query_values_are_redacted(): void
    {
        $this->getJson('/hello?page=2&access_token=abc123&Code=999');

        $query = $this->assertLogged('GET /hello 200')->context['query'];
        $this->assertSame(['page' => '2', 'access_token' => '[redacted]', 'Code' => '[redacted]'], $query);
    }

    public function test_chosen_headers_are_included_and_secrets_redacted(): void
    {
        config(['trace.requests.headers' => ['X-App-Version', 'Authorization']]);

        $this->getJson('/hello', ['X-App-Version' => '1.0.0 (5)', 'Authorization' => 'Bearer secret']);

        $this->assertSame(
            ['X-App-Version' => '1.0.0 (5)', 'Authorization' => '[redacted]'],
            $this->assertLogged('GET /hello 200')->context['headers'],
        );
    }

    public function test_the_signed_in_user_is_named_by_model_and_id(): void
    {
        $this->actingAs(new GenericUser(['id' => 42]))->getJson('/hello');

        $this->assertSame('GenericUser:42', $this->assertLogged('GET /hello 200')->context['user']);
    }

    public function test_server_errors_log_as_errors_and_keep_the_request_id(): void
    {
        $response = $this->getJson('/boom')->assertStatus(500);
        $id = $response->headers->get('X-Request-Id');

        $this->assertNotNull($id);
        $this->assertSame('ERROR', $this->assertLogged('GET /boom 500')->level->getName());
        $this->assertSame($id, $this->assertLogged('Boom')->extra['request_id'] ?? null);
    }

    public function test_slow_requests_log_as_warnings(): void
    {
        config(['trace.requests.slow_ms' => 0]);

        $this->getJson('/hello');

        $this->assertSame('WARNING', $this->assertLogged('GET /hello 200')->level->getName());
    }

    public function test_excluded_paths_are_not_logged_but_still_get_an_id(): void
    {
        $this->get('/up')->assertOk()->assertHeader('X-Request-Id');

        $this->assertNull($this->log('GET /up'));
    }

    public function test_successful_requests_can_be_kept_quiet(): void
    {
        config(['trace.requests.except_successful' => ['hello', 'boom']]);

        $this->getJson('/hello');
        $this->getJson('/boom');

        $this->assertNull($this->log('GET /hello'));
        $this->assertNotNull($this->log('GET /boom 500'));
    }
}
