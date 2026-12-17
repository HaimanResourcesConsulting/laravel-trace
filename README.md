# Laravel Trace

Request IDs and privacy-safe logs for Laravel, so any problem can be traced from the customer's screen to the log lines that explain it.

```
[2026-12-17 09:14:02] production.INFO: POST /api/v1/requests 201 (142.3 ms) {"method":"POST","path":"/api/v1/requests","route":"api.requests.store","status":201,"duration_ms":142.3,"user":"Customer:9f1c2a…","ip":"102.89.4.1"} {"request_id":"01jfa8k2m7q3v5x9c0d4e6g8h1","user":"Customer:9f1c2a…"}
[2026-12-17 09:14:02] production.INFO: Mail sent: RequestReceived {"mailable":"RequestReceived","subject":"We have your request","recipients":1,"to":["a***@example.com"]} {"request_id":"01jfa8k2m7q3v5x9c0d4e6g8h1"}
```

Search any log tool, or [Log Viewer](https://github.com/opcodesio/log-viewer), for the request ID and you get everything that request did: the request line, its queries, emails, outgoing calls, the queued jobs it started, and the error if there was one.

## What it does

- **Request IDs.** Every request gets an ID, returned in the `X-Request-Id` response header and attached to every log line written while it runs, including errors. Queued jobs keep the ID of the request that dispatched them. A client can send its own ID in the same header (a mobile app, a frontend, another service), so the reference on its error screen is the one in your logs.
- **One line per request.** Method, path, route name, status, duration, who made it (`User:12`, `Customer:9f1c…`), IP, and the query string with secrets redacted. Server errors log as errors and slow requests as warnings.
- **Outgoing calls** through Laravel's `Http` client pass the request ID on and are logged with host, path, status and duration.
- **Queued jobs** are logged when they run and when they fail.
- **Mail** is logged with the mailable and subject, and recipients masked (`a***@example.com`).
- **Slow queries**, if you switch them on.
- **JSON log lines**, if your log tooling wants them.

### Privacy

It never logs request or response bodies, and redacts values for keys containing `password`, `token`, `secret`, `code`, `authorization`, `cookie`, `api_key` and `signature`. Outgoing calls are logged without their query string. Email addresses are masked. Query bindings are left out of slow-query logs. Review `redact` in the config for your app.

## Installation

```bash
composer require hrc/laravel-trace
```

That's all: the service provider is discovered automatically and the middleware is added to the front of the global stack. Requires PHP 8.2+ and Laravel 12, or PHP 8.3+ and Laravel 13.

To change the defaults, publish the config:

```bash
php artisan vendor:publish --tag=trace-config
```

## Using the request ID

```php
use HRC\Trace\Trace;

Trace::id();   // "01jfa8k2m7q3v5x9c0d4e6g8h1", also inside queued jobs
Trace::user(); // "Customer:9f1c…", once someone is signed in
```

Show it to people when something goes wrong, so they can quote it:

```blade
<p>Something went wrong. Reference: {{ \HRC\Trace\Trace::id() }}</p>
```

From a client, send your own ID and show it on failure:

```ts
const id = crypto.randomUUID();
const response = await fetch('/api/orders', { headers: { 'X-Request-Id': id } });
if (!response.ok) showError(`Reference: ${id.slice(0, 8)}`);
```

## Configuration

| Key | Default | |
|---|---|---|
| `enabled` | `true` | `TRACE_ENABLED`. Off adds nothing at all. |
| `header` | `X-Request-Id` | Header read from requests and set on responses and outgoing calls. |
| `trust_incoming_id` | `true` | Use a caller's ID when it is 8–128 characters of `A-Z a-z 0-9 . _ : -`. |
| `requests.enabled` | `true` | One line per request. |
| `requests.channel` | default channel | `TRACE_CHANNEL`, to send request lines to their own channel. |
| `requests.slow_ms` | `2000` | Requests slower than this log as warnings. |
| `requests.except` | `up`, assets, debug tools | Paths that are never logged. They still get a request ID. |
| `requests.except_successful` | `[]` | Paths logged only when they fail, such as health checks. |
| `requests.headers` | `[]` | Request headers to include, such as `X-App-Version`. |
| `redact` | see above | Key fragments whose values are replaced with `[redacted]`. |
| `http_client.enabled` | `true` | Trace outgoing `Http` calls. |
| `jobs.enabled` | `true` | Log queued jobs that run and fail. |
| `mail.enabled` | `true` | Log mail sent. |
| `queries.enabled` | `false` | Log queries slower than `queries.slow_ms` (500). |

### JSON log lines

Add the tap to a channel in `config/logging.php`:

```php
'daily' => [
    'driver' => 'daily',
    'path' => storage_path('logs/laravel.log'),
    'tap' => [HRC\Trace\Logging\UseJsonFormatter::class],
],
```

## Testing

```bash
composer test
```

## License

MIT. See [LICENSE](LICENSE).
