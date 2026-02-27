<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerWelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $notifiable->first_name ?? $notifiable->name ?? '';

        return (new MailMessage)
            ->subject(__('customer::customer.welcome_subject'))
            ->greeting($name ? __('Hello') . ' ' . $name . ',' : __('Hello') . '!')
            ->line(__('customer::customer.welcome_subject'))
            ->line(__('customer::customer.welcome_body'))
            ->action(__('customer::customer.go_to_account'), url('/account'));
    }
}
