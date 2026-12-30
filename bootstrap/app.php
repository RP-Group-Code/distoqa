<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\EnsureTwoFactorEnabled::class,
            \App\Http\Middleware\TrackUserActivity::class,
        ]);

        $middleware->alias([
            'twofactor.enforced' => \App\Http\Middleware\EnsureTwoFactorEnabled::class,
            'role.access' => \App\Http\Middleware\EnsureRoleAccess::class,
            'branch.context' => \App\Http\Middleware\UseBranchContext::class,
            'mobile.location' => \App\Http\Middleware\EnsureMobileLocationShared::class,
        ]);

        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, \App\Http\Middleware\UseBranchContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['transaction_otp', 'signature']);
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if (config('app.debug') || $response->getStatusCode() < 400 || $request->expectsJson() || $request->is('api/*')
                || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
                || ! view()->exists('errors.page')) {
                return $response;
            }

            $response->setContent(view('errors.page', [
                'status' => $response->getStatusCode(),
                'exception' => $exception,
            ])->render());
            $response->headers->set('Cache-Control', 'no-store, private');

            return $response;
        });
    })->create();
