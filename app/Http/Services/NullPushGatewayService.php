<?php

namespace App\Http\Services;

use App\Contracts\PushGatewayContract;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;

/** Driver `null` (lokal/test atau kredensial FCM belum ada): Push hanya dicatat ke log `api`. */
class NullPushGatewayService implements PushGatewayContract
{
    protected $headerLog = '[NullPushGatewayService] => ';

    protected $channelLog = 'api';

    public function send(string $token, array $notification, array $data): void
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SEND => '.$traceId.' => send : SKIPPED push driver null',
            ['trace_id' => $traceId, 'token' => DeviceTokenService::mask($token), 'type' => $data['type'] ?? null]
        );
    }
}
