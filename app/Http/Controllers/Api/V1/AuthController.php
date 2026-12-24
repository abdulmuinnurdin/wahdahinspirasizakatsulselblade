<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Api\Auth\AuthenticateUser;
use App\Actions\Auth\TwoFactor\StartTwoFactorChallengeAction;
use App\Actions\Auth\TwoFactor\VerifyTwoFactorChallengeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\TwoFactorChallengeRequest;
use App\Http\Services\AuthActivityRecorder;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\UserSerializer;
use App\Support\TraceId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Autentikasi API berbasis token Sanctum: login, challenge 2FA, profil user login, dan logout. */
class AuthController extends Controller
{
    /**
     * Header log: nama class pemicu, dipakai di setiap entry log.
     *
     * @var string
     */
    protected $headerLog = '[Api\\V1\\AuthController] => ';

    /**
     * Channel log yang dipakai controller ini.
     *
     * @var string
     */
    protected $channelLog = 'auth';

    /**
     * Login dengan email dan password. Balasannya token, atau `challenge_token` kalau user memakai
     * 2FA.
     */
    public function login(LoginRequest $request, AuthenticateUser $authenticateUser)
    {
        $result = $authenticateUser->handle(
            $request->validated('data.attributes.email'),
            $request->validated('data.attributes.password'),
            $request->validated('data.attributes.device_name', 'api'),
        );

        if ($result['two_factor_required']) {
            return JsonApi::response(JsonApi::meta([
                'two_factor_required' => true,
                'method' => $result['method'],
                'challenge_token' => $result['challenge_token'],
            ]));
        }

        return JsonApi::response(JsonApi::document(
            UserSerializer::resource($result['user'], ['token' => $result['token'], 'token_type' => 'Bearer']),
        ));
    }

    /** Menyelesaikan login 2FA dengan kode atau recovery code, lalu menerbitkan token. */
    public function twoFactorChallenge(
        TwoFactorChallengeRequest $request,
        VerifyTwoFactorChallengeAction $verifyTwoFactorChallengeAction,
        AuthActivityRecorder $authActivityRecorder,
    ) {
        $result = $verifyTwoFactorChallengeAction->handle(
            $request->validated('data.attributes.challenge_token'),
            'api',
            $request->validated('data.attributes.code'),
            $request->validated('data.attributes.recovery_code'),
        );

        if (! $result['ok']) {
            return JsonApi::response(['errors' => [
                JsonApi::error(422, 'Unprocessable Entity', __('auth.two_factor.code_invalid'), '/data/attributes/code', code: $result['reason']),
            ]], 422);
        }

        $token = $result['user']->createToken($result['device_name'] ?? 'api')->plainTextToken;

        // Satu-satunya auth.login.succeeded untuk login API ber-2FA, setelah kode benar (AC-ACT-02).
        $authActivityRecorder->loginSucceeded($result['user'], AuthActivityRecorder::VIA_TWO_FACTOR);

        return JsonApi::response(JsonApi::document(
            UserSerializer::resource($result['user'], ['token' => $token, 'token_type' => 'Bearer']),
        ));
    }

    public function resendTwoFactorCode(Request $request, StartTwoFactorChallengeAction $startTwoFactorChallengeAction)
    {
        $request->validate(['data.attributes.challenge_token' => ['required', 'string']]);

        $startTwoFactorChallengeAction->resendEmailCode($request->input('data.attributes.challenge_token'));

        return response()->noContent();
    }

    /** Data user pemilik token yang sedang dipakai. */
    public function me(Request $request)
    {
        $traceId = TraceId::current();

        Log::channel('frontend')->info(
            $this->headerLog.'ME => '.$traceId.' => me : RUN',
            ['trace_id' => $traceId, 'user_id' => $request->user()->id]
        );

        return JsonApi::response(JsonApi::document(
            UserSerializer::resource($request->user()),
        ));
    }

    /** Mencabut token yang sedang dipakai saja. Untuk semua perangkat, lihat logoutAll(). */
    public function logout(Request $request, AuthActivityRecorder $authActivityRecorder)
    {
        $traceId = TraceId::current();
        $userId = $request->user()->id;

        // Dicatat sebelum token dihapus supaya identitas Pelaku tetap utuh (FR-ACT-02).
        $authActivityRecorder->logout($request->user());

        $request->user()->currentAccessToken()->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'LOGOUT => '.$traceId.' => logout : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $userId]
        );

        return response()->noContent();
    }

    /**
     * OQ-LGN-04 (docs/prd/Fix/PRD-Login.md): cabut seluruh personal access token milik user,
     * termasuk token yang dipakai request ini — untuk kasus device hilang/dicuri.
     */
    public function logoutAll(Request $request, AuthActivityRecorder $authActivityRecorder)
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $authActivityRecorder->logoutAll($user);

        $revokedCount = $user->tokens()->delete();
        // HP yang hilang/dicuri juga tidak boleh menerima Push lagi (PRD 21 Q8).
        $removedDevices = $user->deviceTokens()->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'LOGOUT_ALL => '.$traceId.' => logoutAll : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'revoked_tokens' => $revokedCount, 'removed_devices' => $removedDevices]
        );

        return response()->noContent();
    }
}
