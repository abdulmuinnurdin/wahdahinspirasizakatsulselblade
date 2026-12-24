<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\TwoFactor\StartTwoFactorChallengeAction;
use App\Actions\Auth\TwoFactor\VerifyTwoFactorChallengeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\TwoFactorChallengeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Halaman kode 2FA pada login web, setelah password benar dan sebelum session login dibuat. */
class TwoFactorChallengeController extends Controller
{
    protected $headerLog = '[TwoFactorChallengeController] => ';

    protected $channelLog = 'auth';

    public function __construct()
    {
        $this->middleware('guest');
    }

    public function show(Request $request)
    {
        if (! $request->session()->has('two_factor_challenge_token')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    /**
     * Memverifikasi kode atau recovery code, lalu membuat session login. Tanpa challenge aktif,
     * kembali ke halaman login.
     */
    public function store(
        TwoFactorChallengeRequest $request,
        VerifyTwoFactorChallengeAction $verifyTwoFactorChallengeAction,
    ) {
        $token = $request->session()->get('two_factor_challenge_token');

        if (! $token) {
            return redirect()->route('login');
        }

        $result = $verifyTwoFactorChallengeAction->handle(
            $token,
            'web',
            $request->validated('code'),
            $request->validated('recovery_code'),
        );

        if (! $result['ok']) {
            throw ValidationException::withMessages(['code' => [__('auth.two_factor.code_invalid')]]);
        }

        $request->session()->forget('two_factor_challenge_token');

        Auth::login($result['user'], $result['remember']);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function resend(Request $request, StartTwoFactorChallengeAction $startTwoFactorChallengeAction)
    {
        $token = $request->session()->get('two_factor_challenge_token');

        if ($token) {
            $startTwoFactorChallengeAction->resendEmailCode($token);
        }

        return redirect()->route('two-factor.challenge')
            ->with('status', __('auth.two_factor.code_resent'));
    }
}
