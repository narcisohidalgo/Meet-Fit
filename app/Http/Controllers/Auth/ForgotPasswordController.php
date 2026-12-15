<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('guest');
        $this->middleware('throttle:solicitud-restablecimiento')->only('sendResetLinkEmail');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        if (! app()->isProduction() || ! in_array(config('mail.default'), ['log', 'array', 'mailpit', 'failover'], true)) {
            try {
                $this->broker()->sendResetLink($request->only('email'));
            } catch (TransportExceptionInterface $error) {
                Log::warning('No se pudo enviar un correo de recuperación.', ['error' => $error::class]);
            }
        }

        return back()->with('status', 'Si existe una cuenta con ese correo, recibirás instrucciones para restablecer la contraseña.');
    }
}
