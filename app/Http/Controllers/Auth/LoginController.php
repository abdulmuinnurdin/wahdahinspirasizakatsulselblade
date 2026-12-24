<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\TwoFactor\StartTwoFactorChallengeAction;
use App\Http\Controllers\Controller;
use App\Http\Services\AuthActivityRecorder;
use App\Models\User;
use App\Support\EmailHash;
use App\Support\TraceId;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Login dan logout web berbasis session, dengan pembatasan percobaan login dan cabang ke challenge
 * 2FA.
 */
class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers {
        sendFailedLoginResponse as private traitSendFailedLoginResponse;
    }

    /**
     * Header log: nama class pemicu, dipakai di setiap entry log.
     *
     * @var string
     */
    protected $headerLog = '[LoginController] => ';

    /**
     * Channel log yang dipakai controller ini.
     *
     * @var string
     */
    protected $channelLog = 'auth';

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/dashboard';

    public function __construct(
        private readonly StartTwoFactorChallengeAction $startTwoFactorChallengeAction,
        private readonly AuthActivityRecorder $authActivityRecorder,
    ) {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /**
     * Override penuh method `login()` bawaan AuthenticatesUsers (bukan attemptLogin()) supaya
     * bisa menyisipkan cabang 2FA SEBELUM Auth::login() dipanggil, sambil tetap menjaga
     * urutan ThrottlesLogins yang sama (cek lockout -> gagal -> increment -> sendFailedLoginResponse).
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);

        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        $user = User::query()->where($this->username(), $request->input($this->username()))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            $this->incrementLoginAttempts($request);
            // Event `Failed` tidak terpicu (tanpa Auth::attempt()), jadi dicatat eksplisit.
            // Response tetap sama untuk akun ada/tidak ada (BR-ACT-05).
            $this->authActivityRecorder->loginFailed($user, $request->input($this->username()));

            return $this->sendFailedLoginResponse($request);
        }

        if ($user->hasTwoFactorEnabled()) {
            // Password sudah benar -> bukan percobaan login gagal, jangan ikut hitungan lockout.
            $this->clearLoginAttempts($request);

            $challengeToken = $this->startTwoFactorChallengeAction->handle($user, 'web', $request->boolean('remember'));
            $request->session()->put('two_factor_challenge_token', $challengeToken);

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $request->boolean('remember'));

        return $this->sendLoginResponse($request);
    }

    /** Override default hardcode ThrottlesLogins (5) — nilai dari config/rate-limit.php. */
    public function maxAttempts(): int
    {
        return (int) config('rate-limit.web_login.max_attempts');
    }

    public function decayMinutes(): int
    {
        return (int) config('rate-limit.web_login.decay_minutes');
    }

    protected function authenticated(Request $request, $user)
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'LOGIN => '.$traceId.' => authenticated : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.'LOGIN => '.$traceId.' => sendFailedLoginResponse : FAILED',
            ['trace_id' => $traceId, 'email_hash' => EmailHash::make($request->input($this->username()))]
        );

        return $this->traitSendFailedLoginResponse($request);
    }

    protected function loggedOut(Request $request)
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'LOGOUT => '.$traceId.' => loggedOut : SUCCESS',
            ['trace_id' => $traceId]
        );
    }
}
