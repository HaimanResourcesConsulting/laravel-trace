<?php

namespace HRC\Trace\Http;

use HRC\Trace\Trace;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Guzzle middleware for Laravel's Http client: passes the request ID on to
 * the service being called and logs each call. Only the method, host, path,
 * status and duration are logged, never the query string or bodies, which
 * often carry keys and personal data.
 */
class TraceHttpClient
{
    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            $id = Trace::id();
            if ($id !== null) {
                $request = $request->withHeader((string) config('trace.header', 'X-Request-Id'), $id);
            }

            $started = hrtime(true);
            $describe = fn () => [
                'method' => $request->getMethod(),
                'host' => $request->getUri()->getHost(),
                'path' => $request->getUri()->getPath() ?: '/',
                'duration_ms' => round((hrtime(true) - $started) / 1e6, 1),
            ];

            return $handler($request, $options)->then(
                function (ResponseInterface $response) use ($describe) {
                    $context = [...$describe(), 'status' => $response->getStatusCode()];
                    $level = $response->getStatusCode() >= 500 ? 'warning' : (string) config('trace.http_client.level', 'info');
                    Log::log($level, sprintf('HTTP out %s %s%s %d (%s ms)', $context['method'], $context['host'], $context['path'], $context['status'], $context['duration_ms']), $context);

                    return $response;
                },
                function ($reason) use ($describe) {
                    $context = [...$describe(), 'error' => $reason instanceof Throwable ? $reason::class.': '.$reason->getMessage() : (string) $reason];
                    Log::warning(sprintf('HTTP out %s %s%s failed (%s ms)', $context['method'], $context['host'], $context['path'], $context['duration_ms']), $context);

                    return \GuzzleHttp\Promise\Create::rejectionFor($reason);
                },
            );
        };
    }
}
