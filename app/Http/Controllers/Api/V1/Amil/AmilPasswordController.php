<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ResetAmilPasswordRequest;
use App\Http\Services\AmilService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilSerializer;
use App\Models\Amil\Amil;

/** Admin reset password akun yang terhubung ke Amil ini, langsung dari halaman profil Amil. */
class AmilPasswordController extends Controller
{
    public function update(ResetAmilPasswordRequest $request, Amil $amil, AmilService $service)
    {
        $this->authorize('manage', Amil::class);

        $amil = $service->resetPassword($amil, $request->validated('password'));

        return JsonApi::response(JsonApi::document(
            AmilSerializer::resource($amil),
        ));
    }
}
