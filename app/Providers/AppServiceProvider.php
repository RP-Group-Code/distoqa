<?php

namespace App\Providers;

use App\Http\Middleware\TrackUserActivity;
use App\Models\User;
use App\Support\BranchValidator;
use App\Support\UserActivityRecorder;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(UserActivityRecorder::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User && request()->hasSession()) {
                app(UserActivityRecorder::class)->login($event->user, request());
            }
        });
        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user instanceof User && request()->hasSession()) {
                app(UserActivityRecorder::class)->logout($event->user, request());
            }
        });
        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen('eloquent.'.$event.': *', fn (string $name, array $payload) => TrackUserActivity::capture($event, $payload[0] ?? null));
        }

        Gate::define('use-mobile-workspace', fn (User $user) => $user->usesMobileWorkspace());

        Validator::resolver(fn ($translator, $data, $rules, $messages, $attributes) => new BranchValidator($translator, $data, $rules, $messages, $attributes));
    }
}
