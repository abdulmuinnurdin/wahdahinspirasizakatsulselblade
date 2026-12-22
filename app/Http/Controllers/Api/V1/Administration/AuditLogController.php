<?php

namespace App\Http\Controllers\Api\V1\Administration;

use App\Http\Controllers\Controller;
use App\Http\Services\AuditLogService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AuditLogSerializer;
use App\Models\AuditLog\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** FR-AUD-03/04 (.prd/feature/09-audit-trail.md): read-only, tidak ada store/update/destroy. */
class AuditLogController extends Controller
{
    public function index(Request $request, AuditLogService $service)
    {
        $this->authorize('viewAny', AuditLog::class);

        $size = min(
            $request->integer('page.size', config('administration.page_size.audit_logs')),
            config('administration.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'source' => $request->string('filter.source')->toString() === 'archive' ? 'archive' : null,
            'actor_id' => $request->integer('filter.actor_id') ?: null,
            'subject_user_id' => $request->integer('filter.subject_user_id') ?: null,
            'auditable_type' => $request->string('filter.auditable_type')->toString() ?: null,
            'event' => $request->string('filter.event')->toString() ?: null,
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'date_from' => $request->string('filter.date_from')->toString() ?: null,
            'date_to' => $request->string('filter.date_to')->toString() ?: null,
            'trace_id' => Str::isUuid($traceId = $request->string('filter.trace_id')->toString()) ? $traceId : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            AuditLogSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }
}
