<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAsnafCategoryRequest;
use App\Http\Requests\Api\UpdateAsnafCategoryRequest;
use App\Http\Services\AsnafCategoryService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AsnafCategorySerializer;
use App\Models\AsnafCategory\AsnafCategory;
use Illuminate\Http\Request;

/** Master Kategori Asnaf (PRD Modul Program & SPP). Tanpa delete, hanya activate/deactivate. */
class AsnafCategoryController extends Controller
{
    /** Daftar kategori asnaf (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, AsnafCategoryService $service)
    {
        $this->authorize('viewAny', AsnafCategory::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.asnaf_categories')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            AsnafCategorySerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(AsnafCategory $asnafCategory, AsnafCategoryService $service)
    {
        $this->authorize('view', AsnafCategory::class);

        return JsonApi::response(JsonApi::document(
            AsnafCategorySerializer::resource($service->show($asnafCategory)),
        ));
    }

    /** Membuat kategori asnaf baru. Balas 201 beserta header Location. */
    public function store(StoreAsnafCategoryRequest $request, AsnafCategoryService $service)
    {
        $this->authorize('create', AsnafCategory::class);

        $asnafCategory = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AsnafCategorySerializer::resource($asnafCategory)),
            201,
            ['Location' => url("/api/v1/asnaf-categories/{$asnafCategory->id}")],
        );
    }

    public function update(UpdateAsnafCategoryRequest $request, AsnafCategory $asnafCategory, AsnafCategoryService $service)
    {
        $this->authorize('update', AsnafCategory::class);

        $asnafCategory = $service->update($asnafCategory, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AsnafCategorySerializer::resource($asnafCategory),
        ));
    }

    public function activate(AsnafCategory $asnafCategory, AsnafCategoryService $service)
    {
        $this->authorize('manage', AsnafCategory::class);

        return JsonApi::response(JsonApi::document(
            AsnafCategorySerializer::resource($service->activate($asnafCategory)),
        ));
    }

    public function deactivate(AsnafCategory $asnafCategory, AsnafCategoryService $service)
    {
        $this->authorize('manage', AsnafCategory::class);

        return JsonApi::response(JsonApi::document(
            AsnafCategorySerializer::resource($service->deactivate($asnafCategory)),
        ));
    }
}
