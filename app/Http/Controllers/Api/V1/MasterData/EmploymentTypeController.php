<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreEmploymentTypeRequest;
use App\Http\Requests\Api\UpdateEmploymentTypeRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\EmploymentTypeService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\EmploymentTypeSerializer;
use App\Models\EmploymentType\EmploymentType;
use Illuminate\Http\Request;

/** Master jenis hubungan kerja (docs/prd/feature/08-employment.md). Tanpa delete, hanya activate/deactivate. */
class EmploymentTypeController extends Controller
{
    /** Daftar jenis hubungan kerja (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, EmploymentTypeService $service)
    {
        $this->authorize('viewAny', EmploymentType::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.employment_types')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            EmploymentTypeSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(EmploymentType $employmentType, EmploymentTypeService $service)
    {
        $this->authorize('view', EmploymentType::class);

        return JsonApi::response(JsonApi::document(
            EmploymentTypeSerializer::resource($service->show($employmentType)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(EmploymentTypeService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', EmploymentType::class);

        return JsonApi::response(JsonApi::document(['code' => $service->suggestCode($codeGenerator)]));
    }

    /** Membuat jenis hubungan kerja baru. Balas 201 beserta header Location. */
    public function store(StoreEmploymentTypeRequest $request, EmploymentTypeService $service)
    {
        $this->authorize('create', EmploymentType::class);

        $employmentType = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(EmploymentTypeSerializer::resource($employmentType)),
            201,
            ['Location' => url("/api/v1/employment-types/{$employmentType->id}")],
        );
    }

    public function update(UpdateEmploymentTypeRequest $request, EmploymentType $employmentType, EmploymentTypeService $service)
    {
        $this->authorize('update', EmploymentType::class);

        $employmentType = $service->update($employmentType, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            EmploymentTypeSerializer::resource($employmentType),
        ));
    }

    public function activate(EmploymentType $employmentType, EmploymentTypeService $service)
    {
        $this->authorize('manage', EmploymentType::class);

        return JsonApi::response(JsonApi::document(
            EmploymentTypeSerializer::resource($service->activate($employmentType)),
        ));
    }

    public function deactivate(EmploymentType $employmentType, EmploymentTypeService $service)
    {
        $this->authorize('manage', EmploymentType::class);

        return JsonApi::response(JsonApi::document(
            EmploymentTypeSerializer::resource($service->deactivate($employmentType)),
        ));
    }
}
