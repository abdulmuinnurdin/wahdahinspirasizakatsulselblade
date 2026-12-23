<?php

namespace Tests\Feature\Http\Middleware;

use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AssignTraceIdTest extends TestCase
{
    public function test_valid_client_trace_id_is_kept(): void
    {
        $traceId = (string) Str::uuid();

        $this->get('/up', ['X-Trace-Id' => $traceId])->assertHeader('X-Trace-Id', $traceId);
    }

    /** BR-ACT-12: nilai bukan UUID tidak boleh mencapai kolom uuid audit_logs.trace_id. */
    #[DataProvider('invalidTraceIds')]
    public function test_invalid_client_trace_id_is_replaced(string $traceId): void
    {
        $assigned = $this->get('/up', ['X-Trace-Id' => $traceId])->headers->get('X-Trace-Id');

        $this->assertNotSame($traceId, $assigned);
        $this->assertTrue(Str::isUuid($assigned));
    }

    /** @return array<string, array{string}> */
    public static function invalidTraceIds(): array
    {
        return [
            'too long' => [str_repeat('a', 300)],
            'not a uuid' => ['trace-123'],
        ];
    }
}
