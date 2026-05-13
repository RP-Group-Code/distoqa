<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Throwable;

class TwoFactorSetupController extends Controller
{
    /**
     * Show the dedicated two factor setup page.
     */
    public function show(Request $request)
    {
        return view('auth.two-factor-setup', [
            'readyToScan' => (bool) $request->session()->get('twofactor_setup_ready', false),
        ]);
    }

    /**
     * Confirm password and generate a fresh QR secret for setup / rescan.
     */
    public function start(Request $request, EnableTwoFactorAuthentication $enable): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->input('password'), (string) $user?->password)) {
            return back()->withErrors([
                'password' => 'Password konfirmasi tidak sesuai.',
            ]);
        }

        $enable($user, true);

        $user->forceFill([
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->put('twofactor_setup_ready', true);

        return redirect()
            ->route('twofactor.setup')
            ->with('status', 'Password valid. Silakan scan QR dan masukkan kode OTP.');
    }

    /**
     * Confirm the OTP code to finalize two factor setup.
     */
    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        try {
            $confirm($request->user(), $request->input('code'));
        } catch (Throwable $e) {
            return back()->withErrors([
                'code' => 'Kode OTP tidak valid.',
            ])->withInput();
        }

        $request->session()->put('otp_verified', true);
        $request->session()->forget('twofactor_setup_ready');

        return redirect()->route('dashboard');
    }
}
