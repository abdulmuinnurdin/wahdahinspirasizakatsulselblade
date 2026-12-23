<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;

/**
 * Arahkan channel log tertentu (api, urgent, dst) ke Monolog TestHandler in-memory supaya
 * test bisa meng-assert isi log (pesan + trace_id) tanpa menulis file di storage/logs.
 * Panggil captureLogChannels() di awal test SEBELUM channel tersebut pertama kali dipakai.
 */
trait CapturesLogChannels
{
    protected function captureLogChannels(string ...$channels): void
    {
        foreach ($channels as $channel) {
            config(["logging.channels.{$channel}" => [
                'driver' => 'monolog',
                'handler' => TestHandler::class,
                'level' => 'debug',
            ]]);

            Log::forgetChannel($channel);
        }
    }

    /** @return array<int, LogRecord> */
    protected function logRecords(string $channel): array
    {
        $handler = Log::channel($channel)->getLogger()->getHandlers()[0];

        return $handler instanceof TestHandler ? $handler->getRecords() : [];
    }

    protected function assertLogged(string $channel, string $level, string $messageContains, ?string $traceId = null): void
    {
        $found = collect($this->logRecords($channel))->first(fn (LogRecord $record) => strtolower($record->level->getName()) === $level
            && str_contains($record->message, $messageContains)
            && ($traceId === null || ($record->context['trace_id'] ?? null) === $traceId));

        $this->assertNotNull($found, "Expected [{$level}] log on channel [{$channel}] containing [{$messageContains}].");
    }

    protected function assertNothingLogged(string $channel): void
    {
        $this->assertSame([], $this->logRecords($channel), "Expected no log on channel [{$channel}].");
    }
}
