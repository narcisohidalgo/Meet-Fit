<?php

namespace App\Providers;

use Closure;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        Schema::defaultStringLength(191);

        AuthenticateSession::redirectUsing(fn (Request $request) => $request->expectsJson() ? null : route('login'));

        Password::defaults(fn () => Password::min(12)->rules([
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, chr(0)))) {
                    $fail('La contraseña debe ocupar como máximo 72 bytes y no puede contener caracteres nulos.');
                }
            },
        ]));

        ResetPassword::createUrlUsing(fn ($usuario, string $token) => rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $token,
            'email' => $usuario->getEmailForPasswordReset(),
        ], false)
        );
    }
}
