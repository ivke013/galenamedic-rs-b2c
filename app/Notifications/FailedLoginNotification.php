<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FailedLoginNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $ip = '',
        public string $time = ''
    ) {
        if ($this->time === '') {
            $this->time = now()->format('d.m.Y H:i');
        }
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = __('userprofile::userprofile.security.email_failed_login_subject');
        $intro = __('userprofile::userprofile.security.email_failed_login_intro');
        $timeLabel = __('userprofile::userprofile.security.email_time');

        $mail = (new MailMessage)
            ->subject($subject)
            ->line($intro)
            ->line($timeLabel . ': ' . $this->time);

        if ($this->ip !== '') {
            $mail->line(__('userprofile::userprofile.security.email_ip') . ': ' . $this->ip);
        }

        return $mail;
    }
}
