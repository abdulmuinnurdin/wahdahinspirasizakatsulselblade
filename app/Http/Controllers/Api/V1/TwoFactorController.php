<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TwoFactor\ConfirmTwoFactorRequest;
use App\Http\Requests\Api\TwoFactor\DisableTwoFactorRequest;
use App\Http\Requests\Api\TwoFactor\RegenerateRecoveryCodesRequest;
use App\Http\Services\TwoFactorAuthenticationService;
use App\JsonApi\JsonApi;
use Illuminate\Http\Request;

/**
 * API pengaturan 2FA milik user login: setup TOTP/email, konfirmasi, nonaktifkan, dan buat ulang
 * recovery code.
 */
class TwoFactorController extends Controller
{
    protected $headerLog = '[Api\\V1\\TwoFactorController] => ';

    protected $channelLog = 'auth';

    public function setupTotp(Request $request, TwoFactorAuthenticationService $service)
    {
        $result = $service->setupTotp($request->user());

        return JsonApi::response(JsonApi::meta([
            'method' => 'totp',
            'secret' => $result['secret'],
            'qr_code_svg' => $result['qr_code_svg'],
        ]));
    }

    public function setupEmail(Request $request, TwoFactorAuthenticationService $service)
    {
        $service->setupEmail($request->user());

        return JsonApi::response(JsonApi::meta(['method' => 'email']));
    }

    public function confirm(ConfirmTwoFactorRequest $request, TwoFactorAuthenticationService $service)
    {
        $recoveryCodes = $service->confirm($request->user(), $request->validated('data.attributes.code'));

        return JsonApi::response(JsonApi::meta(['recovery_codes' => $recoveryCodes]));
    }

    public function disable(DisableTwoFactorRequest $request, TwoFactorAuthenticationService $service)
    {
        $service->disable($request->user(), $request->validated('data.attributes.password'));

        return response()->noContent();
    }

    public function regenerateRecoveryCodes(RegenerateRecoveryCodesRequest $request, TwoFactorAuthenticationService $service)
    {
        $recoveryCodes = $service->regenerateRecoveryCodes($request->user(), $request->validated('data.attributes.password'));

        return JsonApi::response(JsonApi::meta(['recovery_codes' => $recoveryCodes]));
    }
}
