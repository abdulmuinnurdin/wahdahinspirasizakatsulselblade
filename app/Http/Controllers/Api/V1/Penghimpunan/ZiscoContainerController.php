<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangeZiscoContainerStatusRequest;
use App\Http\Requests\Api\StoreZiscoContainerRequest;
use App\Http\Requests\Api\UpdateZiscoContainerRequest;
use App\Http\Services\DonationTransactionService;
use App\Http\Services\ZiscoContainerService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionSerializer;
use App\JsonApi\Serializers\PickupScheduleSerializer;
use App\JsonApi\Serializers\ZiscoContainerSerializer;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

/**
 * Pundi Sedekah & Kotak Amal (.prd/feature/22-penghimpunan-transaksi.md FR-PHM-03/04).
 * Tanpa delete (BR-PHM-06); status lewat withdraw / mark-lost (BR-PHM-07).
 */
class ZiscoContainerController extends Controller
{
    public function index(Request $request, ZiscoContainerService $service)
    {
        $this->authorize('viewAny', ZiscoContainer::class);

        $request->validate([
            'filter.type' => ['nullable', Rule::in(ZiscoContainer::TYPES)],
            'filter.status' => ['nullable', Rule::in(ZiscoContainer::STATUSES)],
        ]);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.zisco_containers')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'type' => $request->string('filter.type')->toString() ?: null,
            'status' => $request->string('filter.status')->toString() ?: null,
            'donatur_id' => $request->integer('filter.donatur_id') ?: null,
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'preferred_amil_id' => $request->integer('filter.preferred_amil_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ZiscoContainerSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()], 'included' => ZiscoContainerSerializer::included($paginator->getCollection())],
        ));
    }

    /** Lookup Petugas Langganan: Amil ber-assignment aktif di unit itu dan unit di bawahnya. */
    public function collectorOptions(Request $request, ZiscoContainerService $service)
    {
        $this->authorize('pickCollector', ZiscoContainer::class);

        $request->validate(['filter.organization_unit_id' => ['required', 'integer']]);

        $amils = $service->collectorOptions($request->user(), $request->integer('filter.organization_unit_id'));

        return JsonApi::response(JsonApi::document(
            $amils->map(fn ($amil) => ZiscoContainerSerializer::amil($amil))->values()->all(),
            ['meta' => ['total' => $amils->count()]],
        ));
    }

    public function show(ZiscoContainer $ziscoContainer, ZiscoContainerService $service)
    {
        $this->authorize('view', $ziscoContainer);

        return $this->single($service->show($ziscoContainer));
    }

    /**
     * Riwayat jadwal satu Pundi/Kotak, semua status (FR-PHM-03/04 Detail/History). Setiap
     * jadwal membawa `meta.can_correct`: jadwal Selesai tanpa transaksi yang masih dihitung
     * Berhasil, dan user boleh mencatat koreksi (BR-PHM-28).
     */
    public function pickupSchedules(Request $request, ZiscoContainer $ziscoContainer, ZiscoContainerService $service)
    {
        $this->authorize('view', $ziscoContainer);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.pickup_schedules')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->pickupSchedules($ziscoContainer, $size, $page);

        return JsonApi::response(JsonApi::document(
            $this->scheduleResources($request, $ziscoContainer, $paginator),
            ['meta' => ['total' => $paginator->total()], 'included' => PickupScheduleSerializer::included($paginator->getCollection())],
        ));
    }

    /**
     * History satu Pundi/Kotak untuk Android (FR-PHM-11 no. 3): data Pundi/Kotak + jadwal
     * terbaru + Transaksi Zisco terbaru (sebanyak `page[size]`) dalam satu compound document.
     * Transaksi dan ringkasan (FR-PHM-08) hanya disertakan bila user boleh melihat transaksi;
     * daftar lengkapnya lewat /zisco-containers/{id}/pickup-schedules dan
     * /donation-transactions?filter[zisco_container_id]=.
     */
    public function history(Request $request, ZiscoContainer $ziscoContainer, ZiscoContainerService $service, DonationTransactionService $transactionService)
    {
        $this->authorize('view', $ziscoContainer);

        $size = min($request->integer('page.size', config('masterdata.page_size.zisco_containers')), config('masterdata.max_page_size'));

        $container = $service->show($ziscoContainer);
        $resource = ZiscoContainerSerializer::resource($container);
        $included = ZiscoContainerSerializer::included([$container]);

        $schedules = $service->pickupSchedules($container, $size, 1);
        $scheduleResources = $this->scheduleResources($request, $container, $schedules);
        $resource['relationships']['pickup-schedules'] = [
            'data' => array_map(fn (array $item) => ['type' => $item['type'], 'id' => $item['id']], $scheduleResources),
            'meta' => ['total' => $schedules->total()],
        ];
        $included = [...$included, ...$scheduleResources, ...PickupScheduleSerializer::included($schedules->getCollection())];
        $meta = [];

        if ($request->user()->can('viewAny', DonationTransaction::class)) {
            $filters = ['zisco_container_id' => $container->id];
            $transactions = $transactionService->list($request->user(), $filters, $size, 1);
            $transactionResources = DonationTransactionSerializer::collection($transactions->getCollection());

            $resource['relationships']['donation-transactions'] = [
                'data' => array_map(fn (array $item) => ['type' => $item['type'], 'id' => $item['id']], $transactionResources),
                'meta' => ['total' => $transactions->total()],
            ];
            $included = [...$included, ...$transactionResources, ...DonationTransactionSerializer::included($transactions->getCollection())];
            $meta['summary'] = $transactionService->summary($request->user(), $filters);
        }

        // Buang duplikat (amil/unit bisa muncul dari beberapa sumber) dan resource primer itu
        // sendiri: JSON:API melarang satu pasangan type+id muncul dua kali dalam dokumen.
        $primaryKey = 'zisco-containers:'.$container->id;
        $unique = [];
        foreach ($included as $item) {
            $key = $item['type'].':'.$item['id'];
            if ($key !== $primaryKey) {
                $unique[$key] ??= $item;
            }
        }

        $members = ['included' => array_values($unique)];
        if ($meta !== []) {
            $members['meta'] = $meta;
        }

        return JsonApi::response(JsonApi::document($resource, $members));
    }

    public function store(StoreZiscoContainerRequest $request, ZiscoContainerService $service)
    {
        $this->authorize('create', ZiscoContainer::class);

        $container = $service->create($request->user(), $request->validated('data.attributes'));

        return $this->single($container, 201, ['Location' => url("/api/v1/zisco-containers/{$container->id}")]);
    }

    public function update(UpdateZiscoContainerRequest $request, ZiscoContainer $ziscoContainer, ZiscoContainerService $service)
    {
        $this->authorize('update', $ziscoContainer);

        return $this->single($service->update($ziscoContainer, $request->validated('data.attributes', [])));
    }

    public function withdraw(ChangeZiscoContainerStatusRequest $request, ZiscoContainer $ziscoContainer, ZiscoContainerService $service)
    {
        $this->authorize('manage', $ziscoContainer);

        return $this->single($service->changeStatus(
            $ziscoContainer, ZiscoContainer::STATUS_WITHDRAWN, $request->validated('data.attributes.status_note'),
        ));
    }

    public function markLost(ChangeZiscoContainerStatusRequest $request, ZiscoContainer $ziscoContainer, ZiscoContainerService $service)
    {
        $this->authorize('manage', $ziscoContainer);

        return $this->single($service->changeStatus(
            $ziscoContainer, ZiscoContainer::STATUS_LOST_DAMAGED, $request->validated('data.attributes.status_note'),
        ));
    }

    /** @return array<int, array<string, mixed>> */
    private function scheduleResources(Request $request, ZiscoContainer $container, LengthAwarePaginator $paginator): array
    {
        return $paginator->getCollection()->map(function (PickupSchedule $schedule) use ($request, $container) {
            // Relasi diisi dari Pundi/Kotak yang sudah dimuat supaya cek Policy tidak N+1.
            $schedule->setRelation('ziscoContainer', $container);
            $resource = PickupScheduleSerializer::resource($schedule);
            $resource['meta'] = [
                'can_correct' => $schedule->status === PickupSchedule::STATUS_COMPLETED
                    && (int) $schedule->getAttribute('counted_transaction_count') === 0
                    && $request->user()->can('correct', $schedule),
            ];

            return $resource;
        })->values()->all();
    }

    private function single(ZiscoContainer $container, int $status = 200, array $headers = [])
    {
        return JsonApi::response(
            JsonApi::document(ZiscoContainerSerializer::resource($container), ['included' => ZiscoContainerSerializer::included([$container])]),
            $status,
            $headers,
        );
    }
}
