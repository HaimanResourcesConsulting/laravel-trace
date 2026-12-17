<?php

namespace HRC\Trace\Logging;

use Illuminate\Log\Logger;
use Monolog\Formatter\JsonFormatter;

/**
 * Writes a channel's log lines as JSON, one object per line, for log tools.
 * Add it to a channel in config/logging.php:
 *
 *     'daily' => [..., 'tap' => [HRC\Trace\Logging\UseJsonFormatter::class]],
 */
class UseJsonFormatter
{
    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            if (method_exists($handler, 'setFormatter')) {
                $handler->setFormatter(new JsonFormatter(JsonFormatter::BATCH_MODE_NEWLINES, true, true, true));
            }
        }
    }
}
