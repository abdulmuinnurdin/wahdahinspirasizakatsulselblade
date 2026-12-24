<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilAddressRequest;
use App\Http\Requests\Api\UpdateAmilAddressRequest;
use App\Http\Services\AmilAddressService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilAddressSerializer;
use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;

/** Nested di bawah Amil (docs/prd/feature/05). Otorisasi reuse AmilPolicy::update. */
class AmilAddressController extends Controller
{
    /** Membuat alamat Amil baru. Balas 201 beserta header Location. */
    public function store(StoreAmilAddressRequest $request, Amil $amil, AmilAddressService $service)
    {
        $this->authorize('update', $amil);

        $address = $service->create($amil, $request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AmilAddressSerializer::resource($address)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/addresses/{$address->id}")],
        );
    }

    public function update(UpdateAmilAddressRequest $request, Amil $amil, AmilAddress $address, AmilAddressService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($address->amil_id === $amil->id, 404);

        $address = $service->update($address, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AmilAddressSerializer::resource($address),
        ));
    }

    public function destroy(Amil $amil, AmilAddress $address, AmilAddressService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($address->amil_id === $amil->id, 404);

        $service->delete($address);

        return response()->noContent();
    }
}
