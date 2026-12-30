<?php

namespace App\Http\Middleware;

use App\Support\UserActivityRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileLocationShared
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->usesMobileWorkspace()) {
            return $next($request);
        }

        if ($request->routeIs('mobile.listing')) {
            $section = (string) $request->route('section');
            $isSalesman = $user->hasAppRole('salesman');
            abort_if(($section === 'orders' && ! $isSalesman) || ($section === 'cars' && $isSalesman), 403);
        }

        if (app(UserActivityRecorder::class)->hasActiveLocation($user, $request)) {
            return $next($request);
        }

        $message = 'Aktifkan dan bagikan lokasi perangkat terlebih dahulu untuk mengakses menu atau membuat inputan.';

        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            abort(403, $message);
        }

        return redirect()->route('mobile.dashboard')->with('error', $message);
    }
}
