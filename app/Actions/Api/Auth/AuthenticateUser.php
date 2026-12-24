<?php

namespace App\Actions\Api\Auth;

use App\Actions\Auth\TwoFactor\StartTwoFactorChallengeAction;
use App\Http\Services\AuthActivityRecorder;
use App\Models\User;
use App\Support\EmailHash;
use App\Support\TraceId;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Login API dengan email dan password. Menghasilkan token Sanctum, atau challenge token kalau user
 * memakai 2FA.
 */
final class AuthenticateUser
{
    /**
     * Header log: nama class pemicu, dipakai di setiap entry log.
     *
     * @var string
     */
    protected $headerLog = '[AuthenticateUser] => ';

    /**
     * Channel log yang dipakai action ini.
     *
     * @var string
     */
    protected $channelLog = 'auth';

    public function __construct(
        private readonly StartTwoFactorChallengeAction $startTwoFactorChallengeAction,
        private readonly AuthActivityRecorder $authActivityRecorder,
    ) {}

    /**
     * @return array{two_factor_required: bool, user: ?User, token: ?string, method: ?string, challenge_token: ?string}
     */
    public function handle(string $email, string $password, string $deviceName): array
    {
        $traceId = TraceId::current();

        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            Log::channel($this->channelLog)->warning(
                $this->headerLog.'HANDLE => '.$traceId.' => handle : FAILED',
                ['trace_id' => $traceId, 'user_id' => $user?->id, 'email_hash' => EmailHash::make($email), 'device_name' => $deviceName]
            );

            // Login API tidak memicu event Laravel -> dicatat eksplisit (FR-ACT-02, BR-ACT-05).
            $this->authActivityRecorder->loginFailed($user, $email);

            throw ValidationException::withMessages([
                'data.attributes.email' => [__('errors.auth.invalid_credentials')],
            ]);
        }

        if ($user->hasTwoFactorEnabled()) {
            $challengeToken = $this->startTwoFactorChallengeAction->handle($user, 'api', false, $deviceName);

            Log::channel($this->channelLog)->info(
                $this->headerLog.'HANDLE => '.$traceId.' => handle : TWO_FACTOR_REQUIRED',
                ['trace_id' => $traceId, 'user_id' => $user->id, 'device_name' => $deviceName]
            );

            return [
                'two_factor_required' => true,
                'user' => null,
                'token' => null,
                'method' => $user->two_factor_method,
                'challenge_token' => $challengeToken,
            ];
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        Log::channel($this->channelLog)->info(
            $this->headerLog.'HANDLE => '.$traceId.' => handle : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'device_name' => $deviceName]
        );

        // Hanya jalur tanpa 2FA; jalur 2FA dicatat di Api AuthController::twoFactorChallenge (AC-ACT-02).
        $this->authActivityRecorder->loginSucceeded($user, AuthActivityRecorder::VIA_PASSWORD);

        return [
            'two_factor_required' => false,
            'user' => $user,
            'token' => $token,
            'method' => null,
            'challenge_token' => null,
        ];
    }
}
