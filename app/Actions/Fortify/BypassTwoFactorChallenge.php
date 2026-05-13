<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;

class BypassTwoFactorChallenge extends RedirectIfTwoFactorAuthenticatable implements RedirectsIfTwoFactorAuthenticatable
{
    /**
     * Handle the incoming request without redirecting to Fortify challenge page.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  callable  $next
     */
    public function handle($request, $next)
    {
        $this->validateCredentials($request);

        return $next($request);
    }
}

