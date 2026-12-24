<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDeviceTokenRequest;
use App\Http\Services\DeviceTokenService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DeviceTokenSerializer;
use Illuminate\Http\Request;

/**
 * Perangkat Terdaftar milik user yang login (docs/prd/feature/21-notification-locale-web-android.md Q8).
 * Aplikasi Android memanggil store setelah login / saat FCM memberi token baru, dan destroy
 * sebelum logout. Tidak ada Policy: semua operasi dibatasi ke $request->user().
 */
class DeviceTokenController extends Controller
{
    /**
     * Mendaftarkan token perangkat untuk Push. Balas 201 kalau baru, 200 kalau token sudah
     * terdaftar.
     */
    public function store(StoreDeviceTokenRequest $request, DeviceTokenService $service)
    {
        [$deviceToken, $created] = $service->register(
            $request->user(),
            $request->validated('data.attributes.token'),
            $request->validated('data.attributes.platform'),
        );

        return JsonApi::response(
            JsonApi::document(DeviceTokenSerializer::resource($deviceToken)),
            $created ? 201 : 200,
            $created ? ['Location' => url('/api/v1/device-tokens/'.$deviceToken->id)] : [],
        );
    }

    public function destroy(Request $request, string $token, DeviceTokenService $service)
    {
        $service->unregister($request->user(), $token);

        return response()->noContent();
    }
}
