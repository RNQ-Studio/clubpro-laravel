<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PinChangedNotification extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('PIN CEO Pro diperbarui')
            ->line('PIN untuk masuk dan bertransaksi di CEO Pro telah diperbarui.')
            ->line('Jika Anda tidak melakukan perubahan ini, masuk dengan akun Google Anda dan pulihkan PIN.');
    }
}
