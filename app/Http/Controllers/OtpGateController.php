<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\TwoFactorAuthenticationProvider;

class OtpGateController extends Controller
{
    /**
     * Show the OTP gate page.
     */
    public function show()
    {
        return view('auth.otp-gate');
    }

    /**
     * Verify OTP code before granting app access.
     */
    public function verify(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string', 'max:20', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:40', 'required_without:code'],
        ]);

        $user = $request->user();
        $secret = $user?->two_factor_secret;

        if (! filled($secret)) {
            return back()->withErrors([
                'code' => 'Two Factor belum aktif. Klik tombol Scan Two Factory terlebih dahulu.',
            ])->withInput();
        }

        $otpCode = trim($request->string('code')->value());
        $recoveryCode = trim($request->string('recovery_code')->value());
        $isValid = false;

        if ($otpCode !== '') {
            $isValid = $provider->verify(decrypt($secret), $otpCode);

            if (! $isValid) {
                return back()->withErrors([
                    'code' => 'Kode OTP tidak valid.',
                ])->withInput();
            }
        } elseif ($recoveryCode !== '') {
            $availableRecoveryCodes = collect($user?->recoveryCodes() ?? []);
            $isValid = $availableRecoveryCodes->contains($recoveryCode);

            if (! $isValid) {
                return back()->withErrors([
                    'recovery_code' => 'Recovery code tidak valid.',
                ])->withInput();
            }

            $user?->replaceRecoveryCode($recoveryCode);
        } else {
            return back()->withErrors([
                'code' => 'Masukkan OTP code atau recovery code.',
            ])->withInput();
        }

        $request->session()->put('otp_verified', true);

        return redirect()->intended(route('dashboard'));
    }
}
