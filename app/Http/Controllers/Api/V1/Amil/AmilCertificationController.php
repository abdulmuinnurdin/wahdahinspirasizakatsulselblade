<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilCertificationRequest;
use App\Http\Requests\Api\UpdateAmilCertificationRequest;
use App\Http\Services\AmilCertificationService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilCertificationSerializer;
use App\Models\Amil\Amil;
use App\Models\AmilCertification\AmilCertification;

/** Nested di bawah Amil (docs/prd/feature/05). Otorisasi reuse AmilPolicy::update. */
class AmilCertificationController extends Controller
{
    /** Membuat sertifikasi Amil baru. Balas 201 beserta header Location. */
    public function store(StoreAmilCertificationRequest $request, Amil $amil, AmilCertificationService $service)
    {
        $this->authorize('update', $amil);

        $certification = $service->create($amil, $request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AmilCertificationSerializer::resource($certification)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/certifications/{$certification->id}")],
        );
    }

    public function update(UpdateAmilCertificationRequest $request, Amil $amil, AmilCertification $certification, AmilCertificationService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($certification->amil_id === $amil->id, 404);

        $certification = $service->update($certification, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AmilCertificationSerializer::resource($certification),
        ));
    }

    public function destroy(Amil $amil, AmilCertification $certification, AmilCertificationService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($certification->amil_id === $amil->id, 404);

        $service->delete($certification);

        return response()->noContent();
    }
}
