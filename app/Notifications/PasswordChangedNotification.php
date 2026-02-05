<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = app()->getLocale();
        $subject = __('userprofile::userprofile.security.email_subject');
        $intro = __('userprofile::userprofile.security.email_intro');
        $timeLabel = __('userprofile::userprofile.security.email_time');
        $action = __('userprofile::userprofile.security.email_action');

        return (new MailMessage)
            ->subject($subject)
            ->line($intro)
            ->line($timeLabel . ': ' . now()->format('d.m.Y H:i'))
            ->line($action);
    }
}
