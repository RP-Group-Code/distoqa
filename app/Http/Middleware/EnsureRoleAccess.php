<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleAccess
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($user->isAdmin() || $user->hasAppRole($roles)
            || ($user->hasAppRole('hc') && $request->routeIs('human-capital.employees.*', 'human-capital.profile-changes.*', 'human-capital.transfers.*', 'human-capital.letters.*'))) {
            return $next($request);
        }

        abort(403, 'Anda tidak memiliki akses ke menu ini.');
    }
}
