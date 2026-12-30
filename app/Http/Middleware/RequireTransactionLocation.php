<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTransactionLocation
{
    public function handle(Request $request, Closure $next): Response
    {
        $location = $request->session()->get('transaction_location');

        if (is_array($location) && ($location['user_id'] ?? null) === $request->user()?->id
            && is_int($location['reported_at'] ?? null)
            && $location['reported_at'] >= now()->subMinutes(3)->timestamp) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Bagikan lokasi untuk mengakses transaksi finance.'], 403);
        }

        return redirect()->route('dashboard')->with('location_required', true);
    }
}
