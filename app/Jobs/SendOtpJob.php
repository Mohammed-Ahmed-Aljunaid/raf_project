<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use App\Notifications\OtpNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Send OTP via SMS asynchronously.
 */
class SendOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The user ID.
     */
    protected int $userId;

    /**
     * The plain OTP to send.
     */
    protected string $otp;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(int $userId, string $otp)
    {
        $this->userId = $userId;
        $this->otp = $otp;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $user = User::find($this->userId);

        if (! $user) {
            return;
        }

        // Send OTP via notification (uses Laravel's notification system -> configured SMS provider)
        $user->notify(new OtpNotification($this->otp));
    }
}
