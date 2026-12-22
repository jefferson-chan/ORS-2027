<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountApproved extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->from('fs.bd@gmail.com', 'ORS Records Portal')
            ->subject('Your ORS account request has been approved')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your ORS account request has been approved. You can now sign in.')
            ->action('Sign in', route('login'));
    }
}
