<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilTrainingRequest;
use App\Http\Requests\Api\UpdateAmilTrainingRequest;
use App\Http\Services\AmilTrainingService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilTrainingSerializer;
use App\Models\Amil\Amil;
use App\Models\AmilTraining\AmilTraining;

/** Nested di bawah Amil (docs/prd/feature/05). Otorisasi reuse AmilPolicy::update. */
class AmilTrainingController extends Controller
{
    /** Membuat pelatihan Amil baru. Balas 201 beserta header Location. */
    public function store(StoreAmilTrainingRequest $request, Amil $amil, AmilTrainingService $service)
    {
        $this->authorize('update', $amil);

        $training = $service->create($amil, $request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AmilTrainingSerializer::resource($training)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/trainings/{$training->id}")],
        );
    }

    public function update(UpdateAmilTrainingRequest $request, Amil $amil, AmilTraining $training, AmilTrainingService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($training->amil_id === $amil->id, 404);

        $training = $service->update($training, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AmilTrainingSerializer::resource($training),
        ));
    }

    public function destroy(Amil $amil, AmilTraining $training, AmilTrainingService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($training->amil_id === $amil->id, 404);

        $service->delete($training);

        return response()->noContent();
    }
}
