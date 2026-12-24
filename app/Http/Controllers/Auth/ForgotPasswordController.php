<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Services\AuthActivityRecorder;
use App\Support\EmailHash;
use App\Support\TraceId;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

/** Permintaan link reset password lewat email. Setiap permintaan dicatat sebagai Aktivitas. */
class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails {
        sendResetLinkResponse as private traitSendResetLinkResponse;
        sendResetLinkFailedResponse as private traitSendResetLinkFailedResponse;
    }

    /**
     * Header log: nama class pemicu, dipakai di setiap entry log.
     *
     * @var string
     */
    protected $headerLog = '[ForgotPasswordController] => ';

    /**
     * Channel log yang dipakai controller ini.
     *
     * @var string
     */
    protected $channelLog = 'auth';

    public function __construct(private readonly AuthActivityRecorder $authActivityRecorder)
    {
        $this->middleware('guest');
        $this->middleware('throttle:password-reset')->only('sendResetLinkEmail');
    }

    /** Response saat link terkirim. Meng-override bawaan trait untuk mencatat Aktivitas. */
    protected function sendResetLinkResponse(Request $request, $response)
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SENDRESETLINKEMAIL => '.$traceId.' => sendResetLinkResponse : SUCCESS',
            ['trace_id' => $traceId, 'email_hash' => EmailHash::make($request->input('email'))]
        );

        $this->authActivityRecorder->passwordResetRequested($request->input('email'), true);

        return $this->traitSendResetLinkResponse($request, $response);
    }

    /** Response saat link gagal dikirim. Alasannya hanya dicatat di Aktivitas. */
    protected function sendResetLinkFailedResponse(Request $request, $response)
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.'SENDRESETLINKEMAIL => '.$traceId.' => sendResetLinkFailedResponse : FAILED',
            ['trace_id' => $traceId, 'email_hash' => EmailHash::make($request->input('email'))]
        );

        // Event PasswordResetLinkSent hanya terpicu bila akun ada; email tak dikenal tetap
        // dicatat (email_hash saja). Response ke user tidak berubah (BR-ACT-05).
        $this->authActivityRecorder->passwordResetRequested($request->input('email'), false, match ($response) {
            Password::INVALID_USER => 'user_not_found',
            Password::RESET_THROTTLED => 'throttled',
            default => 'failed',
        });

        return $this->traitSendResetLinkFailedResponse($request, $response);
    }
}
