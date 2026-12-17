<?php

namespace HRC\Trace\Support;

use Illuminate\Support\Str;

class RequestId
{
    /** A new ID: a lowercase ULID, sortable by time. */
    public static function generate(): string
    {
        return strtolower((string) Str::ulid());
    }

    /** Whether an ID sent by a caller is safe to use and to log. */
    public static function isValid(?string $id): bool
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9._:-]{8,128}$/', $id) === 1;
    }
}
