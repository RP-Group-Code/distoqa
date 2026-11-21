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

        $request->attributes->set(BranchData::REQUEST_ATTRIBUTE, (int) $branch->id);

        return $next($request);
    }
}
