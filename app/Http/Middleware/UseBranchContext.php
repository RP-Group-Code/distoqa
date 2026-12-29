<?php

namespace App\Http\Middleware;

use App\Support\BranchData;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UseBranchContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $branch = $request->user()?->officeBranch;
        abort_unless($branch && ! $branch->trashed(), 403, 'Akun belum terdaftar pada cabang aktif.');

        $allEmployees = $branch->kode === '0021'
            && ($request->user()->isPowerAdmin() || $request->user()->hasAppRole('hc'))
            && $request->routeIs('human-capital.employees.*', 'human-capital.profile-changes.*', 'human-capital.transfers.*', 'human-capital.letters.*');
        $request->attributes->set('hc_all_branches', $allEmployees);
        $request->attributes->set(BranchData::REQUEST_ATTRIBUTE, $allEmployees ? null : (int) $branch->id);

        return $next($request);
    }
}
