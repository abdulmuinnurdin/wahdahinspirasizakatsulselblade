<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EndEmploymentRequest;
use App\Http\Requests\Api\StoreEmploymentRequest;
use App\Http\Services\EmploymentService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilEmploymentSerializer;
use App\Models\Amil\Amil;
use App\Models\AmilEmployment\AmilEmployment;

/** Nested di bawah Amil (docs/prd/feature/08-employment.md). */
class EmploymentController extends Controller
{
    /** FR-EMP-03: list riwayat employment milik satu Amil. */
    public function index(Amil $amil, EmploymentService $service)
    {
        $this->authorize('view', [AmilEmployment::class, $amil]);

        $employments = $service->listForAmil($amil);

        return JsonApi::response(JsonApi::document(
            AmilEmploymentSerializer::collection($employments),
            ['meta' => ['total' => $employments->count()]],
        ));
    }

    /** Membuat hubungan kerja Amil baru. Balas 201 beserta header Location. */
    public function store(StoreEmploymentRequest $request, Amil $amil, EmploymentService $service)
    {
        $this->authorize('create', [AmilEmployment::class, $amil]);

        $employment = $service->create($amil, $request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AmilEmploymentSerializer::resource($employment)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/employments/{$employment->id}")],
        );
    }

    public function end(EndEmploymentRequest $request, Amil $amil, AmilEmployment $employment, EmploymentService $service)
    {
        $this->authorize('manage', [AmilEmployment::class, $amil]);
        abort_unless($employment->amil_id === $amil->id, 404);

        $employment = $service->end($employment, $request->validated('data.attributes.ends_at'));

        return JsonApi::response(JsonApi::document(
            AmilEmploymentSerializer::resource($employment),
        ));
    }
}
