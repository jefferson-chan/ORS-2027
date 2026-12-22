<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountRequested extends Notification
{
    public function __construct(public User $user) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->from('fs.bd@gmail.com', 'ORS Records Portal')
            ->subject('New ORS account request')
            ->line('A new ORS account request is awaiting your review.')
            ->line('Name: '.$this->user->name)
            ->line('Username: '.$this->user->username)
            ->line('Email: '.$this->user->email)
            ->action('Review account requests', route('admin.users.index'));
    }
}
