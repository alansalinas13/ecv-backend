<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PatientDisabledNotification extends Notification
{
    public function __construct(public array $appointmentIds)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Revisión de citas en ECV')
            ->greeting('Hola')
            ->line('Estas citas siguen agendadas y requieren revisión porque la cuenta de un paciente fue deshabilitada.');

        $mail->line('Citas: #'.implode(', #', $this->appointmentIds));

        return $mail->line('Inicia sesión en ECV y abre Citas para consultar los datos y decidir si corresponde confirmar, mantener o cancelar cada cita.')
            ->salutation('Equipo ECV');
    }
}
