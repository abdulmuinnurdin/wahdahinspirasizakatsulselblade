<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilEducationRequest;
use App\Http\Requests\Api\UpdateAmilEducationRequest;
use App\Http\Services\AmilEducationService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilEducationSerializer;
use App\Models\Amil\Amil;
use App\Models\AmilEducation\AmilEducation;

/** Nested di bawah Amil (docs/prd/feature/05). Otorisasi reuse AmilPolicy::update. */
class AmilEducationController extends Controller
{
    /** Membuat riwayat pendidikan Amil baru. Balas 201 beserta header Location. */
    public function store(StoreAmilEducationRequest $request, Amil $amil, AmilEducationService $service)
    {
        $this->authorize('update', $amil);

        $education = $service->create($amil, $request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AmilEducationSerializer::resource($education)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/educations/{$education->id}")],
        );
    }

    public function update(UpdateAmilEducationRequest $request, Amil $amil, AmilEducation $education, AmilEducationService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($education->amil_id === $amil->id, 404);

        $education = $service->update($education, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AmilEducationSerializer::resource($education),
        ));
    }

    public function destroy(Amil $amil, AmilEducation $education, AmilEducationService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($education->amil_id === $amil->id, 404);

        $service->delete($education);

        return response()->noContent();
    }
}
