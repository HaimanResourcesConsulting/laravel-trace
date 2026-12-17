<?php

namespace HRC\Trace\Listeners;

use HRC\Trace\Support\Redactor;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;

/** Logs each email sent, with recipients' addresses masked. */
class TraceMail
{
    public function handle(MessageSent $event): void
    {
        $email = $event->message;
        $to = array_map(
            fn (Address $address) => Redactor::maskEmail($address->getAddress()),
            [...$email->getTo(), ...$email->getCc(), ...$email->getBcc()],
        );
        $mailable = $event->data['__laravel_mailable'] ?? null;

        $context = array_filter([
            'mailable' => is_string($mailable) ? class_basename($mailable) : null,
            'subject' => $email->getSubject(),
            'recipients' => count($to),
            'to' => $to,
        ], fn ($value) => $value !== null);

        Log::log((string) config('trace.mail.level', 'info'), 'Mail sent: '.($context['mailable'] ?? $email->getSubject() ?? 'message'), $context);
    }
}
