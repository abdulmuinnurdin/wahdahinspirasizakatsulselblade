<?php

namespace App\Http\Controllers\Api\V1\Administration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListAuditLogsRequest;
use App\Http\Services\AuditLogService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AuditLogSerializer;

/**
 * FR-AUD-03/04 (docs/prd/feature/09-audit-trail.md): read-only, tidak ada store/update/destroy.
 * Permission dan semua filter (400 jika tidak valid, §25 D-15) dicek di ListAuditLogsRequest.
 */
class AuditLogController extends Controller
{
    /** Daftar Perubahan Data (Audit Trail) (paginate). */
    public function index(ListAuditLogsRequest $request, AuditLogService $service)
    {
        $size = min(
            $request->integer('page.size', config('administration.page_size.audit_logs')),
            config('administration.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), $request->filters(), $size, $page);

        return JsonApi::response(JsonApi::document(
            AuditLogSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }
}
