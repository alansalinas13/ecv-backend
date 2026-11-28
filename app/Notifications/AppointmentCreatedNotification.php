<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(public Appointment $appointment)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nueva cita registrada')
            ->greeting('Hola ' . $notifiable->name)
            ->line('Fecha y hora: ' . $this->appointment->appointment_date)
            ->line('Por favor, revisa el sistema para gestionar esta cita.');
    }
}
