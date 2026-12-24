<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDonaturCategoryRequest;
use App\Http\Requests\Api\UpdateDonaturCategoryRequest;
use App\Http\Services\DonaturCategoryService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonaturCategorySerializer;
use App\Models\DonaturCategory\DonaturCategory;
use Illuminate\Http\Request;

/** Master Kategori Donatur (docs/prd/feature/14-master-donatur.md §16, FR-DNT-12). Tanpa delete, hanya activate/deactivate (BR-DNT-15). */
class DonaturCategoryController extends Controller
{
    /** Daftar Kategori Donatur (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, DonaturCategoryService $service)
    {
        $this->authorize('viewAny', DonaturCategory::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donatur_categories')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            DonaturCategorySerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(DonaturCategory $donaturCategory, DonaturCategoryService $service)
    {
        $this->authorize('view', DonaturCategory::class);

        return JsonApi::response(JsonApi::document(
            DonaturCategorySerializer::resource($service->show($donaturCategory)),
        ));
    }

    /** Membuat Kategori Donatur baru. Balas 201 beserta header Location. */
    public function store(StoreDonaturCategoryRequest $request, DonaturCategoryService $service)
    {
        $this->authorize('create', DonaturCategory::class);

        $donaturCategory = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(DonaturCategorySerializer::resource($donaturCategory)),
            201,
            ['Location' => url("/api/v1/donatur-categories/{$donaturCategory->id}")],
        );
    }

    public function update(UpdateDonaturCategoryRequest $request, DonaturCategory $donaturCategory, DonaturCategoryService $service)
    {
        $this->authorize('update', DonaturCategory::class);

        $donaturCategory = $service->update($donaturCategory, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            DonaturCategorySerializer::resource($donaturCategory),
        ));
    }

    public function activate(DonaturCategory $donaturCategory, DonaturCategoryService $service)
    {
        $this->authorize('manage', DonaturCategory::class);

        return JsonApi::response(JsonApi::document(
            DonaturCategorySerializer::resource($service->activate($donaturCategory)),
        ));
    }

    public function deactivate(DonaturCategory $donaturCategory, DonaturCategoryService $service)
    {
        $this->authorize('manage', DonaturCategory::class);

        return JsonApi::response(JsonApi::document(
            DonaturCategorySerializer::resource($service->deactivate($donaturCategory)),
        ));
    }
}
