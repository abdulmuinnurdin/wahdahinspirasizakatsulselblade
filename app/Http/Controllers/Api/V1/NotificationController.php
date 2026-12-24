<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Services\NotificationService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\NotificationSerializer;
use Illuminate\Http\Request;

/**
 * Notifikasi milik user yang login (docs/prd/feature/21-notification-locale-web-android.md Q13).
 * Tidak ada Policy: setiap query sudah dibatasi ke $request->user()->notifications().
 */
class NotificationController extends Controller
{
    /**
     * Daftar Notifikasi milik user login (`filter.unread` untuk yang belum dibaca). Jumlah belum
     * dibaca ada di `meta`.
     */
    public function index(Request $request, NotificationService $service)
    {
        $size = min(
            $request->integer('page.size', config('notification.page_size')),
            config('notification.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), $request->boolean('filter.unread'), $size, $page);

        return JsonApi::response(JsonApi::document(
            NotificationSerializer::collection($paginator->getCollection()),
            ['meta' => [
                'total' => $paginator->total(),
                'unread_count' => $service->unreadCount($request->user()),
            ]],
        ));
    }

    public function read(Request $request, string $notification, NotificationService $service)
    {
        return JsonApi::response(JsonApi::document(
            NotificationSerializer::resource($service->markRead($request->user(), $notification)),
        ));
    }

    public function readAll(Request $request, NotificationService $service)
    {
        $service->markAllRead($request->user());

        return response()->noContent();
    }
}
