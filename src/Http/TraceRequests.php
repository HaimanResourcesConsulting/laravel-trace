<?php

namespace HRC\Trace\Http;

use Closure;
use HRC\Trace\Support\Redactor;
use HRC\Trace\Support\RequestId;
use HRC\Trace\Trace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request an ID, returns it in a response header, and writes one
 * log line per request once the response has been sent.
 */
class TraceRequests
{
    private const STARTED = 'trace.started_at';

    public function __construct(private Redactor $redactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) config('trace.header', 'X-Request-Id');
        $incoming = $request->headers->get($header);

        $id = config('trace.trust_incoming_id', true) && RequestId::isValid($incoming)
            ? $incoming
            : RequestId::generate();

        Context::add(Trace::CONTEXT_ID, $id);
        $request->attributes->set(self::STARTED, hrtime(true));

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set($header, $id);

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('trace.requests.enabled', true) || $this->skipped($request, $response)) {
            return;
        }

        $started = $request->attributes->get(self::STARTED);
        $ms = is_int($started) ? round((hrtime(true) - $started) / 1e6, 1) : null;
        $status = $response->getStatusCode();
        $path = '/'.ltrim($request->path(), '/');

        $user = Trace::describeUser($request->user()) ?? Trace::user();

        $context = array_filter([
            'method' => $request->getMethod(),
            'path' => $path,
            'route' => $request->route()?->getName(),
            'status' => $status,
            'duration_ms' => $ms,
            'user' => $user,
            'ip' => $request->ip(),
            'query' => $this->redactor->redact($request->query()) ?: null,
            'headers' => $this->headers($request) ?: null,
        ], fn ($value) => $value !== null);

        $level = match (true) {
            $status >= 500 => 'error',
            $ms !== null && $ms >= (int) config('trace.requests.slow_ms', 2000) => 'warning',
            default => (string) config('trace.requests.level', 'info'),
        };

        Log::channel(config('trace.requests.channel'))
            ->log($level, sprintf('%s %s %d%s', $request->getMethod(), $path, $status, $ms !== null ? " ({$ms} ms)" : ''), $context);
    }

    private function skipped(Request $request, Response $response): bool
    {
        if ($request->is(...(array) config('trace.requests.except', []))) {
            return true;
        }

        $quiet = (array) config('trace.requests.except_successful', []);

        return $quiet !== [] && $response->isSuccessful() && $request->is(...$quiet);
    }

    /** @return array<string, string> */
    private function headers(Request $request): array
    {
        $headers = [];
        foreach ((array) config('trace.requests.headers', []) as $name) {
            $value = $request->headers->get((string) $name);
            if ($value !== null) {
                $headers[(string) $name] = $value;
            }
        }

        return $this->redactor->redact($headers);
    }
}
