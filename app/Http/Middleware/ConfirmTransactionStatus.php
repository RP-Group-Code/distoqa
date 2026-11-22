<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class ConfirmTransactionStatus
{
    public function __construct(private TwoFactorAuthenticationProvider $provider) {}

    public static function statuses(Request $request): array
    {
        return match (true) {
            $request->routeIs('sales-orders.*', 'purchase-orders.*', 'purchase-invoices.*', 'penjualans.*') => ['approved', 'post'],
            $request->routeIs('deliveries.*') => ['delivered', 'post'],
            $request->routeIs('warehouse-loads.*') => ['loaded', 'post'],
            // These payments also create a posted sales document.
            $request->routeIs('sales-invoices.*') => ['paid', 'partial_paid', 'post'],
            default => [],
        };
    }

    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs('*.bulk-status') && (!$request->has('ids') || $request->input('ids') === [])) {
            throw ValidationException::withMessages(['ids' => 'Centang minimal satu transaksi yang ingin diubah statusnya.']);
        }

        $field = $request->routeIs('sales-invoices.*') ? 'payment_status' : 'status';
        if (!$request->routeIs('*.store', '*.update', '*.bulk-status') || !in_array($request->input($field), self::statuses($request), true)) {
            return $next($request);
        }

        $credentials = $request->isJson() ? $request->json() : $request->request;
        $values = $credentials->all();
        $password = $values['current_password'] ?? null;
        $otp = $values['transaction_otp'] ?? null;
        unset($values);
        $credentials->remove('current_password');
        $credentials->remove('transaction_otp');

        $user = $request->user();
        $key = 'transaction-status:'.$user->getAuthIdentifier();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['confirmation' => 'Terlalu banyak percobaan. Coba kembali dalam '.RateLimiter::availableIn($key).' detik.']);
        }

        if (!is_string($password) || !is_string($otp) || !preg_match('/^[0-9]{6}$/D', $otp)
            || !$user->two_factor_confirmed_at || !$user->two_factor_secret
            || !Hash::check($password, $user->getAuthPassword())
            || !$this->provider->verify(decrypt($user->two_factor_secret), $otp)
            || !Cache::add($key.':used:'.hash_hmac('sha256', $otp, config('app.key')), true, 120)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['confirmation' => 'Konfirmasi gagal. Periksa password akun dan masukkan kode terbaru dari Authenticator.']);
        }

        RateLimiter::clear($key);
        return $next($request);
    }
}
