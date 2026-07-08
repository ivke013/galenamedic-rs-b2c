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
        $storeName = function_exists('currentStore') && currentStore()
            ? currentStore()->name
            : config('app.name');

        return (new MailMessage)
            ->subject(__('customer::customer.welcome_email_subject'))
            ->view('emails.customer-welcome', [
                'user' => $notifiable,
                'storeName' => $storeName,
            ]);
    }
}
