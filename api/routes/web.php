<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;
use Laravel\Socialite\Facades\Socialite;
use App\Services\Oauth\SocialAuthenticationService;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

$limiter = config('fortify.limiters.login');

Route::post('/auth/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(array_filter([
        'guest:' . config('fortify.guard'),
        $limiter ? 'throttle:' . $limiter : null,
    ]));

Route::delete('/auth/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:sanctum');

Route::post('auth/register', [RegisteredUserController::class, 'store'])
    ->middleware(array_filter([
        'guest:' . config('fortify.guard'),
        $limiter ? 'throttle:' . $limiter : null,
    ]));

Route::get('/auth/{provider}/redirect', function ($provider) {
    return Socialite::driver($provider)->redirect();
});

Route::get('/auth/{provider}/callback', function ($provider) {
    try {
        $providerUser = Socialite::driver($provider)->stateless()->user();

        (new SocialAuthenticationService($providerUser))->handleCallback();
    } catch (\Exception $e) {
        Log::error('Unexpected social login error', [
            'provider' => $provider,
            'ip' => request()->ip(),
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }

    return redirect(config('app.url') . "/social-login", 302);
});

Route::put('/auth/update-password', [PasswordController::class, 'update'])
    ->middleware([config('fortify.auth_middleware', 'auth') . ':' . config('fortify.guard')])
    ->name('user-password.update');
