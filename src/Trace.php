<?php

namespace HRC\Trace;

use Illuminate\Support\Facades\Context;

/** Read the current trace from anywhere: Trace::id() in a controller, job or view. */
class Trace
{
    public const CONTEXT_ID = 'request_id';

    public const CONTEXT_USER = 'user';

    /** The current request's ID, or the dispatching request's inside a queued job. */
    public static function id(): ?string
    {
        $id = Context::get(self::CONTEXT_ID);

        return is_string($id) ? $id : null;
    }

    /** Who the current request is from, as "Model:id", once they are known. */
    public static function user(): ?string
    {
        $user = Context::get(self::CONTEXT_USER);

        return is_string($user) ? $user : null;
    }

    /** "Customer:9f1c…" for any authenticated model, or null. */
    public static function describeUser(mixed $user): ?string
    {
        if (! is_object($user) || ! method_exists($user, 'getAuthIdentifier')) {
            return null;
        }

        return class_basename($user).':'.$user->getAuthIdentifier();
    }
}
