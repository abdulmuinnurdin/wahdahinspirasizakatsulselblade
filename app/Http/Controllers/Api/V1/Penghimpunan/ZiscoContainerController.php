<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangeZiscoContainerStatusRequest;
use App\Http\Requests\Api\StoreZiscoContainerRequest;
use App\Http\Requests\Api\UpdateZiscoContainerRequest;
use App\Http\Services\ZiscoContainerService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ZiscoContainerSerializer;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Http\Request;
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

    private function single(ZiscoContainer $container, int $status = 200, array $headers = [])
    {
        return JsonApi::response(
            JsonApi::document(ZiscoContainerSerializer::resource($container), ['included' => ZiscoContainerSerializer::included([$container])]),
            $status,
            $headers,
        );
    }
}
