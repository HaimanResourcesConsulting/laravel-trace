<?php

namespace HRC\Trace\Tests;

use HRC\Trace\TraceServiceProvider;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [TraceServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('logging.default', 'testing');
        $app['config']->set('logging.channels.testing', ['driver' => 'monolog', 'handler' => TestHandler::class]);
        $app['config']->set('database.default', 'testing');
    }

    /** @return list<LogRecord> */
    protected function logs(): array
    {
        /** @var TestHandler $handler */
        $handler = $this->app['log']->channel('testing')->getLogger()->getHandlers()[0];

        return $handler->getRecords();
    }

    protected function log(string $startsWith): ?LogRecord
    {
        foreach ($this->logs() as $record) {
            if (str_starts_with($record->message, $startsWith)) {
                return $record;
            }
        }

        return null;
    }

    protected function assertLogged(string $startsWith): LogRecord
    {
        $record = $this->log($startsWith);
        $this->assertNotNull($record, "No log line starts with \"{$startsWith}\". Logged:\n".implode("\n", array_map(fn ($r) => $r->message, $this->logs())));

        return $record;
    }
}
