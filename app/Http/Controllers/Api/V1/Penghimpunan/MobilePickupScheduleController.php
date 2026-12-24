<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Services\MobilePickupScheduleService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\PickupScheduleSerializer;
use App\JsonApi\Serializers\ZiscoContainerSerializer;
use App\Models\Donatur\Donatur;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\ApiFormat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Endpoint khusus aplikasi Android Petugas Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-11 butir 1–3) yang belum ada di PickupScheduleController: "Jadwal saya", ringkasan
 * jumlah, dan detail jadwal dengan lokasi + History ringkas. Catat hasil/tunda memakai
 * `POST /pickup-schedules/{id}/result` (Idempotency-Key wajib, BR-PHM-14/15). Sengaja tanpa
 * bagi tugas/jadwal manual/koreksi (hanya di web, Q27).
 */
class MobilePickupScheduleController extends Controller
{
    /** GET jadwal yang petugasnya Amil milik user login. */
    public function mine(Request $request, MobilePickupScheduleService $service)
    {
        $this->authorize('viewAssignedAny', PickupSchedule::class);

        $request->validate([
            'filter.period' => ['nullable', Rule::in(MobilePickupScheduleService::PERIODS)],
            'filter.date_from' => ['nullable', 'date_format:Y-m-d'],
            'filter.date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:filter.date_from'],
            'filter.status' => ['nullable', Rule::in(PickupSchedule::FILTER_STATUSES)],
            'filter.type' => ['nullable', Rule::in(ZiscoContainer::TYPES)],
            'filter.search' => ['nullable', 'string', 'max:100'],
        ]);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.pickup_schedules')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->mine($request->user()->amil->id, [
            'period' => $request->string('filter.period')->toString() ?: null,
            'date_from' => $request->string('filter.date_from')->toString() ?: null,
            'date_to' => $request->string('filter.date_to')->toString() ?: null,
            'status' => $request->string('filter.status')->toString() ?: null,
            'type' => $request->string('filter.type')->toString() ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            PickupScheduleSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()], 'included' => PickupScheduleSerializer::included($paginator->getCollection())],
        ));
    }

    /** GET ringkasan jumlah jadwal milik petugas (beranda aplikasi). */
    public function summary(Request $request, MobilePickupScheduleService $service)
    {
        $this->authorize('viewAssignedAny', PickupSchedule::class);

        $summary = $service->summary($request->user()->amil->id);

        return JsonApi::response(JsonApi::document([
            'type' => 'pickup-schedule-summaries',
            'id' => (string) $request->user()->amil->id,
            'attributes' => [
                ...$summary,
                'collected_today_formatted' => ApiFormat::rupiah($summary['collected_today']),
                'date' => today()->toDateString(),
            ],
        ]));
    }

    /**
     * GET detail satu jadwal milik petugas: Pundi/Kotak (catatan lokasi), Donatur/lokasi, dan
     * History ringkas (relationship `pickup-schedules` pada Pundi/Kotak). `meta.can_record`
     * menandai apakah hasil masih bisa dicatat dari aplikasi.
     */
    public function show(Request $request, PickupSchedule $pickupSchedule, MobilePickupScheduleService $service)
    {
        $this->authorize('viewAssigned', $pickupSchedule);

        $detail = $service->detail($pickupSchedule);
        $schedule = $detail['schedule'];
        $container = $schedule->ziscoContainer;

        $resource = PickupScheduleSerializer::resource($schedule);
        $resource['meta'] = ['can_record' => $schedule->isScheduled() && $request->user()->can('record', $schedule)];

        $containerResource = ZiscoContainerSerializer::resource($container);
        $containerResource['relationships']['pickup-schedules'] = [
            'data' => $detail['history']->map(fn (PickupSchedule $item) => ['type' => 'pickup-schedules', 'id' => (string) $item->id])->values()->all(),
            'meta' => ['total' => $detail['history_total']],
        ];

        // Pundi/Kotak lengkap & Donatur dengan lokasi ditaruh lebih dulu: per type+id, resource
        // pertama yang dipakai, sehingga versi ringkas dari PickupScheduleSerializer::included
        // terbuang. Resource primer tidak boleh muncul lagi di included (JSON:API).
        $included = [
            $containerResource,
            ...($container->donatur !== null ? [$this->donaturLocation($container->donatur)] : []),
            ...PickupScheduleSerializer::collection($detail['history']),
            ...PickupScheduleSerializer::included([$schedule]),
            ...PickupScheduleSerializer::included($detail['history']),
        ];

        $primaryKey = 'pickup-schedules:'.$schedule->id;
        $unique = [];

        foreach ($included as $item) {
            $key = $item['type'].':'.$item['id'];

            if ($key !== $primaryKey) {
                $unique[$key] ??= $item;
            }
        }

        return JsonApi::response(JsonApi::document($resource, ['included' => array_values($unique)]));
    }

    /** Donatur beserta lokasi untuk navigasi petugas (Kotak Amal: Donatur = Lokasi, FR-PHM-04). */
    private function donaturLocation(Donatur $donatur): array
    {
        return [
            'type' => 'donaturs',
            'id' => (string) $donatur->id,
            'attributes' => [
                'donatur_code' => $donatur->donatur_code,
                'name' => $donatur->name,
                'address' => $donatur->address,
                'city_name' => $donatur->city?->name,
                'phone' => $donatur->phone,
                'latitude' => $donatur->latitude,
                'longitude' => $donatur->longitude,
            ],
            'relationships' => [
                'donatur-type' => ['data' => $donatur->donatur_type_id ? ['type' => 'donatur-types', 'id' => (string) $donatur->donatur_type_id] : null],
            ],
        ];
    }
}
