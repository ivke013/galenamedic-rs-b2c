<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorCodeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $code,
        public int $minutes = 10
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = __('userprofile::userprofile.two_factor.otp_email_subject');
        $intro = __('userprofile::userprofile.two_factor.otp_email_intro');
        $codeLabel = __('userprofile::userprofile.two_factor.otp_email_code');
        $expiry = __('userprofile::userprofile.two_factor.otp_email_expiry', ['minutes' => $this->minutes]);

        return (new MailMessage)
            ->subject($subject)
            ->line($intro)
            ->line($codeLabel . ': **' . $this->code . '**')
            ->line($expiry)
            ->line(__('userprofile::userprofile.two_factor.otp_email_ignore'));
    }
}
