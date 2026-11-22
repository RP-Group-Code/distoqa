<?php

namespace App\Providers;

use App\Models\User;
use App\Support\BranchValidator;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('use-mobile-workspace', fn (User $user) => $user->usesMobileWorkspace());

        Validator::resolver(fn ($translator, $data, $rules, $messages, $attributes) =>
            new BranchValidator($translator, $data, $rules, $messages, $attributes));
    }
}
