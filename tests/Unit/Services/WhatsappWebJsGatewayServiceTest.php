<?php

namespace Tests\Unit\Services;

use App\Contracts\WhatsappGatewayContract;
use App\Exceptions\WhatsappDisconnectedException;
use App\Exceptions\WhatsappGatewayException;
use App\Http\Services\WhatsappWebJsGatewayService;
use App\Support\TraceId;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CapturesLogChannels;
use Tests\TestCase;

class WhatsappWebJsGatewayServiceTest extends TestCase
{
    use CapturesLogChannels;

    private const BASE_URL = 'http://wa-service.test';

    private string $traceId;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'whatsapp.service_url' => self::BASE_URL,
            'whatsapp.service_token' => 'shared-secret',
            'whatsapp.status_cache_ttl' => 30,
        ]);
        $this->captureLogChannels('api', 'urgent');
        $this->traceId = TraceId::set('trace-wa-test');
    }

    protected function tearDown(): void
    {
        TraceId::clear();

        parent::tearDown();
    }

    private function service(): WhatsappWebJsGatewayService
    {
        return app(WhatsappWebJsGatewayService::class);
    }

    public function test_contract_is_bound_to_whatsapp_web_js_gateway(): void
    {
        $this->assertInstanceOf(WhatsappWebJsGatewayService::class, app(WhatsappGatewayContract::class));
    }

    public function test_send_posts_normalized_number_with_token_and_trace_id_and_logs_success_to_api(): void
    {
        Http::fake([
            self::BASE_URL.'/status' => Http::response(['connected' => true]),
            self::BASE_URL.'/send-message' => Http::response(['success' => true]),
        ]);

        $this->service()->send('0812-3456-7890', 'Halo');

        Http::assertSent(fn (Request $request) => $request->url() === self::BASE_URL.'/send-message'
            && $request->method() === 'POST'
            && $request['phone'] === '6281234567890'
            && $request['message'] === 'Halo'
            && $request->hasHeader('X-Service-Token', 'shared-secret')
            && $request->hasHeader('X-Trace-Id', $this->traceId));
        $this->assertLogged('api', 'info', 'requestSendMessage : SUCCESS', $this->traceId);
        $this->assertLogged('api', 'info', 'requestStatus : SUCCESS', $this->traceId);
        $this->assertNothingLogged('urgent');
    }

    /** BR-ACT-05 revisi (§25 D-01): nomor telepon tidak masuk log, utuh maupun tersamar. */
    public function test_success_log_contains_no_phone_number_in_any_form(): void
    {
        Http::fake([
            self::BASE_URL.'/status' => Http::response(['connected' => true]),
            self::BASE_URL.'/send-message' => Http::response(['success' => true]),
        ]);

        $this->service()->send('6281234567890', 'Halo');

        $this->assertApiLogHasNoPhone();
    }

    public function test_failed_send_log_contains_no_phone_number_in_any_form(): void
    {
        Http::fake([
            self::BASE_URL.'/status' => Http::response(['connected' => true]),
            self::BASE_URL.'/send-message' => Http::response(['error' => 'boom'], 500),
        ]);

        try {
            $this->service()->send('6281234567890', 'Halo');
            $this->fail('Expected WhatsappGatewayException.');
        } catch (WhatsappGatewayException) {
            $this->assertApiLogHasNoPhone();
        }
    }

    public function test_invalid_number_log_contains_no_phone_number_in_any_form(): void
    {
        Http::fake();

        try {
            $this->service()->send('0812-3456-7890-12345', 'Halo');
            $this->fail('Expected WhatsappGatewayException.');
        } catch (WhatsappGatewayException) {
            $this->assertLogged('api', 'warning', 'normalizeNumber : INVALID', $this->traceId);
            $this->assertApiLogHasNoPhone('0812');
        }
    }

    private function assertApiLogHasNoPhone(string $needle = '62812'): void
    {
        $records = $this->logRecords('api');
        $this->assertNotEmpty($records);

        foreach ($records as $record) {
            $this->assertArrayNotHasKey('phone', $record->context);
            $encoded = $record->message.json_encode($record->context);
            $this->assertStringNotContainsString($needle, $encoded);
            $this->assertStringNotContainsString('7890', $encoded);
        }
    }

    public function test_failed_send_throws_and_logs_error_to_api_without_urgent(): void
    {
        Http::fake([
            self::BASE_URL.'/status' => Http::response(['connected' => true]),
            self::BASE_URL.'/send-message' => Http::response(['success' => false, 'error' => 'boom'], 500),
        ]);

        try {
            $this->service()->send('081234567890', 'Halo');
            $this->fail('Expected WhatsappGatewayException.');
        } catch (WhatsappGatewayException $e) {
            $this->assertNotInstanceOf(WhatsappDisconnectedException::class, $e);
        }

        $this->assertLogged('api', 'error', 'requestSendMessage : FAILED', $this->traceId);
        $this->assertNothingLogged('urgent');
        $this->assertNull(Cache::get(WhatsappWebJsGatewayService::CACHE_KEY_STATUS), 'Failed send must force a fresh status check.');
    }

    public function test_disconnected_session_fails_fast_and_escalates_to_urgent(): void
    {
        Http::fake([
            self::BASE_URL.'/status' => Http::response(['connected' => false]),
            self::BASE_URL.'/send-message' => Http::response(['success' => true]),
        ]);

        $this->expectException(WhatsappDisconnectedException::class);

        try {
            $this->service()->send('081234567890', 'Halo');
        } finally {
            Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/send-message'));
            $this->assertLogged('api', 'error', 'ensureConnected : DISCONNECTED', $this->traceId);
            $this->assertLogged('urgent', 'error', 'ensureConnected', $this->traceId);
        }
    }

    public function test_status_check_is_cached_between_messages(): void
    {
        Http::fake([
            self::BASE_URL.'/status' => Http::response(['connected' => true]),
            self::BASE_URL.'/send-message' => Http::response(['success' => true]),
        ]);

        $this->service()->send('081234567890', 'Pesan 1');
        $this->service()->send('081234567891', 'Pesan 2');

        $statusCalls = Http::recorded(fn (Request $request) => str_ends_with($request->url(), '/status'));
        $this->assertCount(1, $statusCalls);
        $this->assertTrue(Cache::get(WhatsappWebJsGatewayService::CACHE_KEY_STATUS));
    }

    public function test_status_is_checked_again_after_cache_expires(): void
    {
        Http::fake([
            self::BASE_URL.'/status' => Http::response(['connected' => true]),
            self::BASE_URL.'/send-message' => Http::response(['success' => true]),
        ]);

        $this->service()->send('081234567890', 'Pesan 1');
        $this->travel(31)->seconds();
        $this->service()->send('081234567890', 'Pesan 2');

        $this->assertCount(2, Http::recorded(fn (Request $request) => str_ends_with($request->url(), '/status')));
    }

    public function test_unreachable_service_throws_retryable_exception_without_urgent(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        try {
            $this->service()->send('081234567890', 'Halo');
            $this->fail('Expected WhatsappGatewayException.');
        } catch (WhatsappGatewayException $e) {
            $this->assertNotInstanceOf(WhatsappDisconnectedException::class, $e);
        }

        $this->assertLogged('api', 'error', 'requestStatus : UNREACHABLE', $this->traceId);
        $this->assertNothingLogged('urgent');
        $this->assertNull(Cache::get(WhatsappWebJsGatewayService::CACHE_KEY_STATUS), 'Unreachable result must not be cached.');
    }

    public function test_invalid_number_is_rejected_before_any_http_call(): void
    {
        Http::fake();

        $this->expectException(WhatsappGatewayException::class);

        try {
            $this->service()->send('021-1234567', 'Halo');
        } finally {
            Http::assertNothingSent();
        }
    }
}
