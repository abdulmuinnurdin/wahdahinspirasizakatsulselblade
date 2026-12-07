<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilAvatarRequest;
use App\Http\Services\AmilAvatarService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilSerializer;
use App\Models\Amil\Amil;

/** FR-AMIL-07a jalur 2: ganti avatar langsung, tanpa lewat upload dokumen. */
class AmilAvatarController extends Controller
{
    public function store(StoreAmilAvatarRequest $request, Amil $amil, AmilAvatarService $service)
    {
        $this->authorize('update', Amil::class);

        $amil = $service->replace($amil, $request->file('avatar'));

        return JsonApi::response(JsonApi::document(
            AmilSerializer::resource($amil),
        ));
    }

    public function destroy(Amil $amil, AmilAvatarService $service)
    {
        $this->authorize('update', Amil::class);

        $amil = $service->remove($amil);

        return JsonApi::response(JsonApi::document(
            AmilSerializer::resource($amil),
        ));
    }
}
