<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProvinceRequest;
use App\Http\Requests\Api\UpdateProvinceRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\ProvinceService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\CountrySerializer;
use App\JsonApi\Serializers\ProvinceSerializer;
use App\Models\Province\Province;
use Illuminate\Http\Request;

/** Master geografi (00PRD/features/01-master-organization.md). Tanpa delete, hanya activate/deactivate. */
class ProvinceController extends Controller
{
    private const ALLOWED_INCLUDES = ['country'];

    /** Daftar Provinsi (paginate). Filter: `country_id`, `is_active`, `search`. */
    public function index(Request $request, ProvinceService $service)
    {
        $this->authorize('viewAny', Province::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.provinces')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);
        $with = $this->requestedIncludes($request);

        $paginator = $service->list([
            'country_id' => $request->input('filter.country_id'),
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page, $with);

        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::collection($paginator->getCollection()),
            array_filter([
                'meta' => ['total' => $paginator->total()],
                'included' => $this->includedFor($paginator->getCollection(), $with),
            ]),
        ));
    }

    /** Detail Provinsi, dengan Negara induknya kalau diminta lewat `include`. */
    public function show(Request $request, Province $province, ProvinceService $service)
    {
        $this->authorize('view', Province::class);

        $with = $this->requestedIncludes($request);
        $province = $service->show($province, $with);

        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($province),
            array_filter([
                'included' => $this->includedFor([$province], $with),
            ]),
        ));
    }

    /** @return array<int, string> */
    private function requestedIncludes(Request $request): array
    {
        $requested = array_filter(explode(',', (string) $request->input('include')));

        return array_values(array_intersect($requested, self::ALLOWED_INCLUDES));
    }

    /**
     * Menyusun `included` berisi Negara induk tanpa duplikat, hanya kalau `include=country`
     * diminta.
     *
     * @param  iterable<Province>  $provinces
     * @param  array<int, string>  $with
     * @return array<int, array<string, mixed>>
     */
    private function includedFor(iterable $provinces, array $with): array
    {
        if (! in_array('country', $with, true)) {
            return [];
        }

        $included = [];

        foreach ($provinces as $province) {
            if (! $province->relationLoaded('country') || ! $province->country) {
                continue;
            }

            $key = 'countries:'.$province->country->getKey();
            $included[$key] ??= CountrySerializer::resource($province->country);
        }

        return array_values($included);
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(Request $request, ProvinceService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', Province::class);

        $code = $service->suggestCode($request->integer('country_id') ?: null, $codeGenerator);

        return JsonApi::response(JsonApi::document(['code' => $code]));
    }

    /** Membuat Provinsi baru. Balas 201 beserta header Location. */
    public function store(StoreProvinceRequest $request, ProvinceService $service)
    {
        $this->authorize('create', Province::class);

        $province = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(ProvinceSerializer::resource($province)),
            201,
            ['Location' => url("/api/v1/provinces/{$province->id}")],
        );
    }

    public function update(UpdateProvinceRequest $request, Province $province, ProvinceService $service)
    {
        $this->authorize('update', Province::class);

        $province = $service->update($province, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($province),
        ));
    }

    public function activate(Province $province, ProvinceService $service)
    {
        $this->authorize('manage', Province::class);

        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($service->activate($province)),
        ));
    }

    public function deactivate(Province $province, ProvinceService $service)
    {
        $this->authorize('manage', Province::class);

        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($service->deactivate($province)),
        ));
    }
}
