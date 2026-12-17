# Changelog

## 1.0.0 — 2026-12-17

- Request IDs: generated per request, or taken from a safe incoming `X-Request-Id`; returned in the response header and added to every log line through Laravel's Context, including queued jobs.
- One log line per request with method, path, route, status, duration, user, IP, redacted query string and chosen headers. 5xx log as errors, slow requests as warnings.
- Optional traces: outgoing `Http` client calls (passing the request ID on), queued jobs, mail with masked addresses, slow database queries.
- `UseJsonFormatter` tap for JSON log lines.
- Supports Laravel 12 and 13. Laravel 11 is left out: every release has unpatched security advisories, and Composer refuses to install them.
