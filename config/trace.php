<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tracing on or off
    |--------------------------------------------------------------------------
    | Off, nothing is added: no request IDs, no request log, no listeners.
    */

    'enabled' => env('TRACE_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Request ID
    |--------------------------------------------------------------------------
    | Every request gets an ID, added to every log line written while it runs
    | (and to queued jobs it dispatches) and returned in this response header.
    | A caller can send its own ID in the same header, for example a mobile
    | app, so its error screen and the server logs share one reference.
    | Incoming IDs are only used when they are 8 to 128 safe characters.
    */

    'header' => 'X-Request-Id',

    'trust_incoming_id' => env('TRACE_TRUST_INCOMING_ID', true),

    /*
    |--------------------------------------------------------------------------
    | Request log
    |--------------------------------------------------------------------------
    | One line per request: method, path, route, status, duration and who
    | made it. Bodies are never logged. Query string values for the keys in
    | `redact` are replaced. Requests slower than `slow_ms` log as warnings
    | and server errors (5xx) as errors.
    */

    'requests' => [
        'enabled' => env('TRACE_REQUESTS', true),
        'channel' => env('TRACE_CHANNEL'), // null: the default log channel
        'level' => 'info',
        'slow_ms' => (int) env('TRACE_SLOW_REQUEST_MS', 2000),
        'except' => [
            'up',
            'favicon.ico',
            'build/*',
            'vendor/*',
            '_debugbar/*',
            'telescope/*',
            'horizon/*',
        ],
        // Except these when the response is a success: health checks and
        // polling that would only add noise.
        'except_successful' => [],
        // Request headers to include, for example 'X-App-Version'. Values of
        // sensitive headers are redacted.
        'headers' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Redaction
    |--------------------------------------------------------------------------
    | Keys whose values are replaced with "[redacted]" wherever this package
    | logs keys and values: query strings and headers. Matched without regard
    | to case, and as a substring, so "access_token" matches "token".
    */

    'redact' => [
        'password',
        'token',
        'secret',
        'code',
        'authorization',
        'cookie',
        'api_key',
        'apikey',
        'signature',
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional traces
    |--------------------------------------------------------------------------
    */

    // Outgoing calls through Laravel's Http client: passes the request ID on
    // in the same header, and logs method, host, path, status and duration.
    'http_client' => [
        'enabled' => env('TRACE_HTTP_CLIENT', true),
        'level' => 'info',
    ],

    // Queued jobs: logs each job that runs and each that fails. Jobs carry
    // the request ID of the request that dispatched them.
    'jobs' => [
        'enabled' => env('TRACE_JOBS', true),
        'level' => 'info',
    ],

    // Mail: logs each message sent, with the mailable, subject and how many
    // recipients. Addresses are masked: a***@example.com.
    'mail' => [
        'enabled' => env('TRACE_MAIL', true),
        'level' => 'info',
    ],

    // Database queries slower than `slow_ms`. Bindings are left out unless
    // `bindings` is true, since they often hold personal data.
    'queries' => [
        'enabled' => env('TRACE_SLOW_QUERIES', false),
        'slow_ms' => (int) env('TRACE_SLOW_QUERY_MS', 500),
        'bindings' => false,
        'level' => 'warning',
    ],

];
