<?php

use App\Http\Controllers\OtpGateController;
use App\Http\Controllers\TwoFactorSetupController;
use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth/login');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/otp-gate', [OtpGateController::class, 'show'])->name('otp.gate');
    Route::post('/otp-gate', [OtpGateController::class, 'verify'])->name('otp.gate.verify');
    Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'show'])->name('twofactor.setup');
    Route::post('/two-factor/setup/start', [TwoFactorSetupController::class, 'start'])->name('twofactor.setup.start');
    Route::post('/two-factor/setup/confirm', [TwoFactorSetupController::class, 'confirm'])->name('twofactor.setup.confirm');

    Route::middleware('twofactor.enforced')->group(function () {
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('dashboard');

        Route::resource('barang', ItemController::class)
            ->except(['show'])
            ->parameters(['barang' => 'item'])
            ->names('items');
    });
});
