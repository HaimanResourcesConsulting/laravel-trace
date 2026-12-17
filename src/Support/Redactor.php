<?php

namespace HRC\Trace\Support;

/** Hides secrets and personal data before anything is logged. */
class Redactor
{
    public const REDACTED = '[redacted]';

    /** @param  list<string>  $keys */
    public function __construct(private array $keys) {}

    /**
     * Replaces the values of sensitive keys, at any depth.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $values[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

        return $values;
    }

    public function isSensitive(string $key): bool
    {
        $key = strtolower($key);
        foreach ($this->keys as $sensitive) {
            if ($sensitive !== '' && str_contains($key, strtolower($sensitive))) {
                return true;
            }
        }

        return false;
    }

    /** "ada@example.com" → "a***@example.com". */
    public static function maskEmail(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false || $at === 0) {
            return '***';
        }

        return $email[0].'***'.substr($email, $at);
    }
}
