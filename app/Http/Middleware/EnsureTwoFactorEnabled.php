<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorEnabled
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($request->routeIs('profile.show') && $user->usesMobileWorkspace()) {
            return redirect()->route('mobile.profile');
        }

        if ($request->is('livewire/*')) {
            return $next($request);
        }

        $hasEnabledTwoFactor = (bool) $user->hasEnabledTwoFactorAuthentication();

        $allowedWhenTwoFactorDisabled = $request->routeIs(
            'profile.show',
            'user-profile-information.update',
            'user-password.update',
            'password.confirm',
            'password.confirm.*',
            'twofactor.setup',
            'twofactor.setup.*',
            'logout'
        );

        if (! $hasEnabledTwoFactor) {
            $request->session()->forget('otp_verified');

            if ($allowedWhenTwoFactorDisabled) {
                return $next($request);
            }

            return redirect()
                ->route('twofactor.setup')
                ->with('status', 'Two Factor belum aktif. Silakan scan QR untuk mengaktifkan OTP.');
        }

        if ($request->routeIs(
            'otp.gate',
            'otp.gate.verify',
            'twofactor.setup',
            'twofactor.setup.*',
            'profile.show',
            'user-profile-information.update',
            'user-password.update',
            'password.confirm',
            'password.confirm.*',
            'logout'
        )) {
            return $next($request);
        }

        if (session('otp_verified') === true) {
            return $next($request);
        }

        return redirect()
            ->route('otp.gate')
            ->with('status', 'Masukkan kode OTP atau scan Two Factor terlebih dahulu.');
    }
}
