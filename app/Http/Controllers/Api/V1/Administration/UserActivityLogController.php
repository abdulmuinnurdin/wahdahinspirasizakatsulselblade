<?php

namespace App\Http\Controllers\Api\V1\Administration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListUserActivityLogsRequest;
use App\Http\Services\UserActivityLogService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\UserActivityLogSerializer;

/**
 * Tab "Aktivitas User" menu Audit Trail (docs/prd/feature/09-audit-trail.md FR-ACT-07). Read-only:
 * tidak ada store/update/destroy, termasuk untuk super-admin (AC-ACT-10). Permission dicek di
 * ListUserActivityLogsRequest::authorize(), scope unit di UserActivityLogService.
 */
class UserActivityLogController extends Controller
{
    /** Daftar Aktivitas user (Audit Trail) (paginate). */
    public function index(ListUserActivityLogsRequest $request, UserActivityLogService $service)
    {
        $size = min(
            $request->integer('page.size', config('administration.page_size.user_activity_logs')),
            config('administration.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), $request->filters(), $size, $page);

        return JsonApi::response(JsonApi::document(
            UserActivityLogSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }
}
