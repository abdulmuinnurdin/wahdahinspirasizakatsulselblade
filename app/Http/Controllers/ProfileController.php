<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ConfirmTwoFactorRequest;
use App\Http\Requests\Profile\DisableTwoFactorRequest;
use App\Http\Requests\Profile\RegenerateRecoveryCodesRequest;
use App\Http\Requests\UpdateProfileAvatarRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Services\ProfileAvatarService;
use App\Http\Services\ProfileService;
use App\Http\Services\TwoFactorAuthenticationService;
use App\Support\TraceId;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/** Halaman profil user login: data diri, password, avatar, dan pengaturan 2FA. */
class ProfileController extends Controller
{
    /**
     * Header log: nama class pemicu, dipakai di setiap entry log.
     *
     * @var string
     */
    protected $headerLog = '[ProfileController] => ';

    /**
     * Channel log yang dipakai controller ini.
     *
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Menampilkan halaman profil user login. */
    public function edit(): View
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'EDIT => '.$traceId.' => edit : RUN',
            ['trace_id' => $traceId, 'user_id' => auth()->id()]
        );

        return view('profile.edit', [
            'user' => auth()->user(),
        ]);
    }

    /** Menyimpan nama, email, dan password baru (opsional). */
    public function update(UpdateProfileRequest $request, ProfileService $profileService): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $profileService->update($user, $request->validated());

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return redirect()->route('profile.edit')->with('status', __('profile.status.updated'));
    }

    /** Mengganti avatar user login. */
    public function updateAvatar(UpdateProfileAvatarRequest $request, ProfileAvatarService $profileAvatarService): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = auth()->user();

        $profileAvatarService->replace($user, $request->file('avatar'), audit: true);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE_AVATAR => '.$traceId.' => updateAvatar : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return redirect()->route('profile.edit')->with('status', __('profile.status.avatar_updated'));
    }

    /** Menghapus avatar user login. */
    public function removeAvatar(Request $request, ProfileAvatarService $profileAvatarService): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $profileAvatarService->remove($user, audit: true);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REMOVE_AVATAR => '.$traceId.' => removeAvatar : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return redirect()->route('profile.edit')->with('status', __('profile.status.avatar_removed'));
    }

    /** Memulai setup 2FA dengan aplikasi authenticator. Belum aktif sampai confirmTwoFactor(). */
    public function setupTwoFactorTotp(Request $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $result = $service->setupTotp($user);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SETUP_TWO_FACTOR_TOTP => '.$traceId.' => setupTwoFactorTotp : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        // secret & QR cuma tampil sekali di halaman berikutnya (flash, tidak disimpan di session permanen).
        return redirect()->route('profile.edit')->with([
            'two_factor_pending_secret' => $result['secret'],
            'two_factor_pending_qr_svg' => $result['qr_code_svg'],
        ]);
    }

    /** Memulai setup 2FA lewat OTP email. Belum aktif sampai confirmTwoFactor(). */
    public function setupTwoFactorEmail(Request $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $service->setupEmail($user);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SETUP_TWO_FACTOR_EMAIL => '.$traceId.' => setupTwoFactorEmail : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return redirect()->route('profile.edit')->with('status', __('profile.status.two_factor_email_otp_sent'));
    }

    public function resendTwoFactorSetupEmailOtp(Request $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $service->resendSetupEmailOtp($request->user());

        return redirect()->route('profile.edit')->with('status', __('profile.status.two_factor_email_otp_sent'));
    }

    /** Mengaktifkan 2FA setelah kode setup benar. */
    public function confirmTwoFactor(ConfirmTwoFactorRequest $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $recoveryCodes = $service->confirm($user, $request->validated('code'));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CONFIRM_TWO_FACTOR => '.$traceId.' => confirmTwoFactor : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        // Recovery codes cuma tampil SEKALI di halaman berikutnya — tidak pernah lagi setelah ini.
        return redirect()->route('profile.edit')->with([
            'status' => __('profile.status.two_factor_enabled'),
            'two_factor_recovery_codes' => $recoveryCodes,
        ]);
    }

    /** Menonaktifkan 2FA setelah password dikonfirmasi. */
    public function disableTwoFactor(DisableTwoFactorRequest $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $service->disable($user, $request->validated('password'));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DISABLE_TWO_FACTOR => '.$traceId.' => disableTwoFactor : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return redirect()->route('profile.edit')->with('status', __('profile.status.two_factor_disabled'));
    }

    /** Membuat ulang recovery code setelah password dikonfirmasi. Kode lama tidak berlaku lagi. */
    public function regenerateTwoFactorRecoveryCodes(RegenerateRecoveryCodesRequest $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $traceId = TraceId::current();
        $user = $request->user();

        $recoveryCodes = $service->regenerateRecoveryCodes($user, $request->validated('password'));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REGENERATE_TWO_FACTOR_RECOVERY_CODES => '.$traceId.' => regenerateTwoFactorRecoveryCodes : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id]
        );

        return redirect()->route('profile.edit')->with([
            'status' => __('profile.status.two_factor_recovery_codes_regenerated'),
            'two_factor_recovery_codes' => $recoveryCodes,
        ]);
    }
}
