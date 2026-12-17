<?php

namespace HRC\Trace\Listeners;

use HRC\Trace\Trace;
use Illuminate\Support\Facades\Context;

/**
 * Adds who is signed in to the trace as soon as they are known, so log
 * lines written later in the request say who they are about.
 */
class RecordUser
{
    /** Handles Laravel's Authenticated event and Sanctum's TokenAuthenticated. */
    public function handle(object $event): void
    {
        $user = match (true) {
            isset($event->user) => $event->user,
            isset($event->token) => $event->token->tokenable ?? null,
            default => null,
        };
        $user = Trace::describeUser($user);
        if ($user !== null) {
            Context::add(Trace::CONTEXT_USER, $user);
        }
    }
}
