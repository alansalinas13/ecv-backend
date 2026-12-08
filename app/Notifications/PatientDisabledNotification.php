<?php

namespace App\Notifications;

use Illuminate\Support\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PatientDisabledNotification extends Notification
{
    public function __construct(public string $patientName, public Collection $appointments)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Citas agendadas con un paciente cuya cuenta fue deshabilitada')
            ->greeting('Hola '.$notifiable->name)
            ->line("La cuenta de {$this->patientName} fue deshabilitada en ECV. Estas citas siguen agendadas:");

        foreach ($this->appointments as $appointment) {
            $status = $appointment->status === 'confirmed' ? 'Confirmada' : 'Pendiente';
            $mail->line("Cita #{$appointment->id} · {$appointment->appointment_date} · {$status}");
        }

        return $mail->line('Ingresa a Citas en ECV para revisar cada turno. Puedes cancelar la cita, confirmar una pendiente o mantener una que ya esté confirmada.');
    }
}
