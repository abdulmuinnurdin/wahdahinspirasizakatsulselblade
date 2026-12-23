<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AssignPickupScheduleRequest;
use App\Http\Requests\Api\BulkAssignPickupScheduleRequest;
use App\Http\Requests\Api\RecordPickupResultRequest;
use App\Http\Requests\Api\StorePickupCorrectionRequest;
use App\Http\Requests\Api\StorePickupScheduleRequest;
use App\Http\Requests\Api\UpdatePickupScheduleRequest;
use App\Http\Services\PickupCorrectionService;
use App\Http\Services\PickupResultService;
use App\Http\Services\PickupScheduleService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionSerializer;
use App\JsonApi\Serializers\PickupScheduleSerializer;
use App\JsonApi\Serializers\ZiscoContainerSerializer;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Jadwal Penjemputan (.prd/feature/22-penghimpunan-transaksi.md FR-PHM-05). Tanpa delete;
 * jadwal ditutup lewat catat hasil (recordResult) atau saat Pundi/Kotak ditarik (BR-PHM-07).
 */
class PickupScheduleController extends Controller
{
    private const CONTAINER_OPTIONS_LIMIT = 20;

    public function index(Request $request, PickupScheduleService $service)
    {
        $this->authorize('viewAny', PickupSchedule::class);

        $request->validate([
            'filter.date_from' => ['nullable', 'date_format:Y-m-d'],
            'filter.date_to' => ['nullable', 'date_format:Y-m-d'],
            'filter.type' => ['nullable', Rule::in(ZiscoContainer::TYPES)],
            'filter.status' => ['nullable', Rule::in(PickupSchedule::FILTER_STATUSES)],
            'filter.unassigned' => ['nullable', 'boolean'],
        ]);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.pickup_schedules')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'date_from' => $request->string('filter.date_from')->toString() ?: null,
            'date_to' => $request->string('filter.date_to')->toString() ?: null,
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'type' => $request->string('filter.type')->toString() ?: null,
            'status' => $request->string('filter.status')->toString() ?: null,
            'amil_id' => $request->integer('filter.amil_id') ?: null,
            'unassigned' => $request->boolean('filter.unassigned'),
            'zisco_container_id' => $request->integer('filter.zisco_container_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            PickupScheduleSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()], 'included' => PickupScheduleSerializer::included($paginator->getCollection())],
        ));
    }

    /**
     * Lookup petugas: per unit (`filter[organization_unit_id]`) atau untuk sekumpulan jadwal
     * (`filter[pickup_schedule_ids]=1,2,3`, hanya Amil yang sah di semua unit jadwal itu).
     */
    public function collectorOptions(Request $request, PickupScheduleService $service)
    {
        $this->authorize('listCollectors', PickupSchedule::class);

        $request->validate([
            'filter.organization_unit_id' => ['required_without:filter.pickup_schedule_ids', 'nullable', 'integer'],
            'filter.pickup_schedule_ids' => ['required_without:filter.organization_unit_id', 'nullable', 'string', 'regex:/^\d+(,\d+)*$/'],
        ]);

        $scheduleIds = array_slice(
            array_map('intval', array_filter(explode(',', $request->string('filter.pickup_schedule_ids')->toString()))),
            0,
            PickupScheduleService::BULK_ASSIGN_MAX,
        );

        $amils = $service->collectorOptions($request->user(), $request->integer('filter.organization_unit_id') ?: null, $scheduleIds);

        return JsonApi::response(JsonApi::document(
            $amils->map(fn ($amil) => ZiscoContainerSerializer::amil($amil))->values()->all(),
            ['meta' => ['total' => $amils->count()]],
        ));
    }

    /** Lookup Pundi/Kotak aktif tanpa jadwal terbuka untuk form jadwal manual (BR-PHM-12). */
    public function containerOptions(Request $request, PickupScheduleService $service)
    {
        $this->authorize('assignAny', PickupSchedule::class);

        $containers = $service->containerOptions(
            $request->user(),
            $request->string('filter.search')->toString() ?: null,
            self::CONTAINER_OPTIONS_LIMIT,
        );

        $included = [];

        foreach ($containers as $container) {
            $included['donaturs:'.$container->donatur_id] = [
                'type' => 'donaturs', 'id' => (string) $container->donatur_id,
                'attributes' => ['donatur_code' => $container->donatur?->donatur_code, 'name' => $container->donatur?->name],
            ];
            $included['organization-units:'.$container->organization_unit_id] = [
                'type' => 'organization-units', 'id' => (string) $container->organization_unit_id,
                'attributes' => ['name' => $container->organizationUnit?->name],
            ];
        }

        return JsonApi::response(JsonApi::document(
            $containers->map(fn ($container) => PickupScheduleSerializer::container($container))->values()->all(),
            ['meta' => ['total' => $containers->count()], 'included' => array_values($included)],
        ));
    }

    public function show(PickupSchedule $pickupSchedule, PickupScheduleService $service)
    {
        $this->authorize('view', $pickupSchedule);

        return $this->single($service->show($pickupSchedule));
    }

    public function store(StorePickupScheduleRequest $request, PickupScheduleService $service)
    {
        $this->authorize('assignAny', PickupSchedule::class);

        $schedule = $service->createManual($request->user(), $request->validated('data.attributes'));

        return $this->single($schedule, 201, ['Location' => url("/api/v1/pickup-schedules/{$schedule->id}")]);
    }

    /** Ubah tanggal jadwal terbuka. */
    public function update(UpdatePickupScheduleRequest $request, PickupSchedule $pickupSchedule, PickupScheduleService $service)
    {
        $this->authorize('assign', $pickupSchedule);

        return $this->single($service->reschedule($pickupSchedule, $request->validated('data.attributes.scheduled_date')));
    }

    public function assign(AssignPickupScheduleRequest $request, PickupSchedule $pickupSchedule, PickupScheduleService $service)
    {
        $this->authorize('assign', $pickupSchedule);

        return $this->single($service->assign($request->user(), $pickupSchedule, (int) $request->validated('data.attributes.amil_id')));
    }

    /** Partial success: jadwal yang tidak sah dilaporkan di `meta.skipped`, sisanya diproses. */
    public function bulkAssign(BulkAssignPickupScheduleRequest $request, PickupScheduleService $service)
    {
        $this->authorize('assignAny', PickupSchedule::class);

        $result = $service->bulkAssign(
            $request->user(),
            $request->validated('data.attributes.pickup_schedule_ids'),
            (int) $request->validated('data.attributes.amil_id'),
        );

        $assigned = PickupSchedule::query()->whereKey($result['assigned'])->with(PickupScheduleService::RELATIONS)->orderBy('id')->get();

        return JsonApi::response(JsonApi::document(
            PickupScheduleSerializer::collection($assigned),
            [
                'meta' => ['assigned' => count($result['assigned']), 'skipped' => $result['skipped']],
                'included' => PickupScheduleSerializer::included($assigned),
            ],
        ));
    }

    /**
     * Catat hasil Penjemputan (BR-PHM-14/15). Respons: jadwal yang dicatat, dengan Transaksi
     * Zisco (bila nominal > 0) dan jadwal berikutnya (otomatis atau hasil penundaan) di
     * `included`; id keduanya juga di `meta`.
     */
    public function recordResult(RecordPickupResultRequest $request, PickupSchedule $pickupSchedule, PickupScheduleService $scheduleService, PickupResultService $resultService)
    {
        $this->authorize('record', $pickupSchedule);

        $result = $resultService->record($request->user(), $pickupSchedule, $request->validated('data.attributes'));

        $schedule = $scheduleService->show($result['schedule']);
        $included = PickupScheduleSerializer::included([$schedule]);

        if ($result['transaction'] !== null) {
            $included[] = DonationTransactionSerializer::resource($result['transaction']);
        }

        if ($result['next_schedule'] !== null) {
            $included[] = PickupScheduleSerializer::resource($result['next_schedule']);
        }

        return JsonApi::response(JsonApi::document(PickupScheduleSerializer::resource($schedule), [
            'included' => $included,
            'meta' => [
                'donation_transaction_id' => $result['transaction'] ? (string) $result['transaction']->id : null,
                'next_pickup_schedule_id' => $result['next_schedule'] ? (string) $result['next_schedule']->id : null,
            ],
        ]));
    }

    /**
     * "Catat koreksi" (BR-PHM-28): Transaksi Zisco pengganti dengan `pickup_schedule_id` sama,
     * tanpa jadwal baru. Respons: transaksi baru (201), jadwal di `included`.
     */
    public function storeCorrection(StorePickupCorrectionRequest $request, PickupSchedule $pickupSchedule, PickupScheduleService $scheduleService, PickupCorrectionService $correctionService)
    {
        $this->authorize('correct', $pickupSchedule);

        $transaction = $correctionService->record($request->user(), $pickupSchedule, $request->validated('data.attributes'));
        $schedule = $scheduleService->show($pickupSchedule->refresh());

        return JsonApi::response(
            JsonApi::document(DonationTransactionSerializer::resource($transaction), [
                'included' => [PickupScheduleSerializer::resource($schedule), ...PickupScheduleSerializer::included([$schedule])],
            ]),
            201,
            ['Location' => url("/api/v1/donation-transactions/{$transaction->id}")],
        );
    }

    private function single(PickupSchedule $schedule, int $status = 200, array $headers = [])
    {
        return JsonApi::response(
            JsonApi::document(PickupScheduleSerializer::resource($schedule), ['included' => PickupScheduleSerializer::included([$schedule])]),
            $status,
            $headers,
        );
    }
}
