<?php

namespace Tests\Unit\Support;

use App\Support\EmailHash;
use Monolog\LogRecord;
use Tests\Concerns\CapturesLogChannels;
use Tests\TestCase;

class EmailHashTest extends TestCase
{
    use CapturesLogChannels;

    protected function setUp(): void
    {
        parent::setUp();

        EmailHash::resetMissingKeyReport();
        config(['audit.hash_key' => 'unit-test-key']);
    }

    protected function tearDown(): void
    {
        EmailHash::resetMissingKeyReport();

        parent::tearDown();
    }

    public function test_hash_is_hmac_sha256_of_normalized_email_with_audit_key(): void
    {
        $this->assertSame(
            hash_hmac('sha256', 'amil@example.test', 'unit-test-key'),
            EmailHash::make('amil@example.test')
        );
    }

    public function test_case_and_surrounding_whitespace_produce_the_same_hash(): void
    {
        $this->assertSame(EmailHash::make('amil@example.test'), EmailHash::make('  Amil@Example.TEST '));
    }

    public function test_hash_does_not_contain_the_email(): void
    {
        $hash = EmailHash::make('amil@example.test');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $hash);
        $this->assertStringNotContainsString('amil', $hash);
    }

    public function test_different_key_gives_different_hash(): void
    {
        $first = EmailHash::make('amil@example.test');

        config(['audit.hash_key' => 'other-key']);

        $this->assertNotSame($first, EmailHash::make('amil@example.test'));
    }

    public function test_hash_does_not_fall_back_to_app_key(): void
    {
        $this->assertNotSame(
            hash_hmac('sha256', 'amil@example.test', (string) config('app.key')),
            EmailHash::make('amil@example.test')
        );
    }

    public function test_empty_or_null_email_returns_null(): void
    {
        $this->assertNull(EmailHash::make(null));
        $this->assertNull(EmailHash::make('   '));
    }

    public function test_missing_key_returns_null_and_warns_urgent_once(): void
    {
        config(['audit.hash_key' => '']);
        $this->captureLogChannels('urgent');

        $this->assertNull(EmailHash::make('amil@example.test'));
        $this->assertNull(EmailHash::make('other@example.test'));

        $records = $this->logRecords('urgent');
        $this->assertCount(1, $records);
        $this->assertLogged('urgent', 'error', '[EmailHash] => MAKE =>');
        $this->assertNotEmpty($records[0]->context['trace_id'] ?? null);
        $this->assertStringNotContainsString(
            'example.test',
            collect($records)->map(fn (LogRecord $r) => $r->message.json_encode($r->context))->implode('')
        );
    }
}
