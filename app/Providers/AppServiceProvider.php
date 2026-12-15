<?php

namespace App\Providers;

use App\Models\User;
use Closure;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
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

        ResetPassword::toMailUsing(function (User $usuario, string $token): MailMessage {
            $url = rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $usuario->getEmailForPasswordReset(),
            ], false);
            $minutos = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Restablece tu contraseña · Meet&Fit')
                ->greeting('Hola,')
                ->line('Recibimos una solicitud para restablecer tu contraseña.')
                ->action('Restablecer contraseña', $url)
                ->line("Este enlace caduca en $minutos minutos y solo se puede usar una vez.")
                ->line('Si no solicitaste el cambio, puedes ignorar este mensaje.')
                ->salutation('Meet&Fit');
        });
    }
}
