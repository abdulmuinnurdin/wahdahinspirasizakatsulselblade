<?php

namespace App\Http\Middleware;

use App\Support\TraceId;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Memberi setiap request satu trace ID (dari header `X-Trace-Id` atau dibuat baru) untuk log,
 * audit, dan response.
 */
class AssignTraceId
{
    public function handle(Request $request, Closure $next)
    {
        // Header dikendalikan client: hanya UUID valid yang diterima, karena nilainya masuk ke
        // kolom uuid audit_logs.trace_id di dalam transaction mutasi (BR-ACT-12).
        $clientTraceId = $request->header('X-Trace-Id');
        $traceId = Str::isUuid($clientTraceId) ? $clientTraceId : TraceId::generate();
        TraceId::set($traceId);

        $response = $next($request);
        $response->headers->set('X-Trace-Id', $traceId);

        return $response;
    }
}
