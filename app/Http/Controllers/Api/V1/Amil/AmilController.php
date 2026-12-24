<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilRequest;
use App\Http\Requests\Api\UpdateAmilRequest;
use App\Http\Services\AmilService;
use App\Http\Services\CodeGeneratorService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilSerializer;
use App\Models\Amil\Amil;
use Illuminate\Http\Request;

/** Profil Amil inti (docs/prd/feature/05-amil-profile-personal-data.md). */
class AmilController extends Controller
{
    /**
     * Daftar Amil (paginate). Filter: `search`, `country_id`, `province_id`, `city_id`,
     * `outlet_id`.
     */
    public function index(Request $request, AmilService $service)
    {
        $this->authorize('viewAny', Amil::class);

        $size = min(
            $request->integer('page.size', config('amil.page_size')),
            config('amil.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'search' => $request->string('filter.search')->toString() ?: null,
            'country_id' => $request->input('filter.country_id'),
            'province_id' => $request->input('filter.province_id'),
            'city_id' => $request->input('filter.city_id'),
            'outlet_id' => $request->input('filter.outlet_id'),
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            AmilSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Amil $amil, AmilService $service)
    {
        $this->authorize('view', $amil);

        return JsonApi::response(JsonApi::document(
            AmilSerializer::resource($service->show($amil)),
        ));
    }

    /** Saran kode untuk tombol "Generate" di amil.create (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-06). */
    public function nextCode(AmilService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', Amil::class);

        return JsonApi::response(JsonApi::document(['code' => $service->suggestCode($codeGenerator)]));
    }

    /** Membuat Amil baru. Balas 201 beserta header Location. */
    public function store(StoreAmilRequest $request, AmilService $service)
    {
        $this->authorize('create', Amil::class);

        $amil = $service->create($request->validated('data.attributes'), $request->user());

        return JsonApi::response(
            JsonApi::document(AmilSerializer::resource($amil)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}")],
        );
    }

    public function update(UpdateAmilRequest $request, Amil $amil, AmilService $service)
    {
        $this->authorize('update', $amil);

        $amil = $service->update($amil, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AmilSerializer::resource($amil),
        ));
    }
}
