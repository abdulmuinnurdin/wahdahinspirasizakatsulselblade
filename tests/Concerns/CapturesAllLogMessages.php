<?php

namespace Tests\Concerns;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

/**
 * Tangkap SEMUA pesan log dari channel mana pun (auth, frontend, urgent, stack, dst) lewat
 * event MessageLogged, untuk test penjaga data yang tidak boleh masuk log (BR-ACT-05).
 * Panggil captureAllLogMessages() di awal test.
 */
trait CapturesAllLogMessages
{
    /** @var array<int, MessageLogged> */
    protected array $capturedLogMessages = [];

    protected function captureAllLogMessages(): void
    {
        $this->capturedLogMessages = [];

        Event::listen(MessageLogged::class, function (MessageLogged $event): void {
            $this->capturedLogMessages[] = $event;
        });
    }

    protected function assertNoLogContains(string $needle): void
    {
        $this->assertNotEmpty($this->capturedLogMessages, 'Expected at least one log message to inspect.');

        foreach ($this->capturedLogMessages as $event) {
            $haystack = mb_strtolower($event->message.' '.json_encode($event->context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));

            $this->assertStringNotContainsString(mb_strtolower($needle), $haystack, "Log [{$event->level}] {$event->message} contains a forbidden value.");
        }
    }

    protected function assertSomeLogContains(string $messageContains, array $contextSubset = []): void
    {
        $found = collect($this->capturedLogMessages)->contains(
            fn (MessageLogged $event) => str_contains($event->message, $messageContains)
                && array_intersect_key($event->context, $contextSubset) == $contextSubset
        );

        $this->assertTrue($found, "Expected a log containing [{$messageContains}] with the given context.");
    }
}
