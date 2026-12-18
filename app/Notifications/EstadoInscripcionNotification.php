<?php

namespace App\Notifications;

use App\Enums\AvisoInscripcion;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class EstadoInscripcionNotification extends Notification
{
    public function __construct(public readonly AvisoInscripcion $aviso, public readonly string $actividad) {}

    /** @return list<string> */
    public function via(User $usuario): array
    {
        return ['mail'];
    }

    public function toMail(User $usuario): MailMessage
    {
        [$asunto, $mensaje] = match ($this->aviso) {
            AvisoInscripcion::Confirmada => ['Plaza confirmada', 'Tu inscripción está confirmada.'],
            AvisoInscripcion::EnEspera => ['En lista de espera', 'El aforo está completo. Te avisaremos si consigues una plaza.'],
            AvisoInscripcion::Promovida => ['Tienes una plaza', 'Se ha liberado una plaza y tu inscripción está confirmada.'],
            AvisoInscripcion::Retirada => ['Inscripción retirada', 'El organizador ha retirado tu inscripción.'],
        };

        return (new MailMessage)
            ->subject($asunto.' · Meet&Fit')
            ->view(['html' => 'mail.inscripcion', 'text' => 'mail.inscripcion-texto'], [
                'asunto' => $asunto,
                'nombre' => $usuario->name,
                'actividad' => $this->actividad,
                'mensaje' => $mensaje,
                'url' => rtrim(config('app.url'), '/').route('usuario.actividades', absolute: false),
            ]);
    }
}
