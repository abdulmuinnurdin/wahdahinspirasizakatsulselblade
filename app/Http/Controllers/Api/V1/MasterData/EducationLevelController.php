<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreEducationLevelRequest;
use App\Http\Requests\Api\UpdateEducationLevelRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\EducationLevelService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\EducationLevelSerializer;
use App\Models\EducationLevel\EducationLevel;
use Illuminate\Http\Request;

/** Master tingkat pendidikan (docs/prd/feature/04-master-education-document.md). Tanpa delete, hanya activate/deactivate. */
class EducationLevelController extends Controller
{
    /** Daftar tingkat pendidikan (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, EducationLevelService $service)
    {
        $this->authorize('viewAny', EducationLevel::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.education_levels')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            EducationLevelSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(EducationLevel $educationLevel, EducationLevelService $service)
    {
        $this->authorize('view', EducationLevel::class);

        return JsonApi::response(JsonApi::document(
            EducationLevelSerializer::resource($service->show($educationLevel)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(EducationLevelService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', EducationLevel::class);

        return JsonApi::response(JsonApi::document(['code' => $service->suggestCode($codeGenerator)]));
    }

    /** Membuat tingkat pendidikan baru. Balas 201 beserta header Location. */
    public function store(StoreEducationLevelRequest $request, EducationLevelService $service)
    {
        $this->authorize('create', EducationLevel::class);

        $educationLevel = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(EducationLevelSerializer::resource($educationLevel)),
            201,
            ['Location' => url("/api/v1/education-levels/{$educationLevel->id}")],
        );
    }

    public function update(UpdateEducationLevelRequest $request, EducationLevel $educationLevel, EducationLevelService $service)
    {
        $this->authorize('update', EducationLevel::class);

        $educationLevel = $service->update($educationLevel, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            EducationLevelSerializer::resource($educationLevel),
        ));
    }

    public function activate(EducationLevel $educationLevel, EducationLevelService $service)
    {
        $this->authorize('manage', EducationLevel::class);

        return JsonApi::response(JsonApi::document(
            EducationLevelSerializer::resource($service->activate($educationLevel)),
        ));
    }

    public function deactivate(EducationLevel $educationLevel, EducationLevelService $service)
    {
        $this->authorize('manage', EducationLevel::class);

        return JsonApi::response(JsonApi::document(
            EducationLevelSerializer::resource($service->deactivate($educationLevel)),
        ));
    }
}
