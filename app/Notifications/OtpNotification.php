<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Send OTP notification via SMS.
 */
class OtpNotification extends Notification
{
    use Queueable;

    /**
     * The OTP code.
     */
    public string $otp;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(string $otp)
    {
        $this->otp = $otp;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        // Send via SMS channel
        // The actual SMS driver (nexmo, twilio, etc.) should be configured in config/services.php
        return ['sms'];
    }

    /**
     * Get the SMS representation of the notification.
     *
     * @param  mixed  $notifiable
     */
    public function toSms($notifiable): string
    {
        return "Your verification code is: {$this->otp}";
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array<string, mixed>
     */
    public function toArray($notifiable): array
    {
        return [
            'otp' => $this->otp,
        ];
    }
}
