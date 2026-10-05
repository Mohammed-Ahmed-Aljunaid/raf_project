<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    /**
     * OtpService instance
     */
    protected $otpService;

    /**
     * Create a new service instance.
     */
    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Register a new user.
     *
     * @return User
     */
    public function register(array $data)
    {
        // Verify OTP first
        $this->otpService->verify($data['phone'], $data['otp']);

        // Create user
        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            // Other fields would be set based on user type (customer/pharmacy/etc.)
        ]);

        // Fire registration event
        Event::dispatch(new Registered($user));

        return $user;
    }

    /**
     * Attempt to authenticate a user.
     *
     * @return bool
     */
    public function attempt(array $credentials)
    {
        // Fire attempting event
        Event::dispatch(new Attempting($credentials));

        // This would typically integrate with Laravel's auth system
        // For now, we'll return false as a placeholder
        // Actual implementation would check credentials against database

        return false; // Placeholder
    }

    /**
     * Initiate password reset for a user.
     *
     * @return string Token if user exists, null otherwise
     */
    public function sendResetLink(string $email)
    {
        // Check if user exists
        $user = User::where('email', $email)->first();

        if (! $user) {
            // For security, we don't reveal that user doesn't exist
            // But we still generate and store a token to prevent email enumeration
            $user = null; // We'll still create a token record
        }

        // Generate token
        $token = Str::random(60);

        // Hash token for storage (like Laravel's built-in auth)
        $hashedToken = hash('sha256', $token);

        // Store token
        \DB::table('password_resets')->insert([
            'email' => $email,
            'token' => $hashedToken,
            'created_at' => now(),
        ]);

        // Return token only if user exists (in real implementation, we'd send email here)
        // For security in API context, we might not return the token at all
        return $user ? $token : null;
    }

    /**
     * Reset user password.
     *
     * @return bool
     */
    public function reset(string $email, string $token, string $password)
    {
        // Get token record
        $record = \DB::table('password_resets')
            ->where('email', $email)
            ->first();

        if (! $record) {
            return false;
        }

        // Hash the provided token to compare with stored hash
        $hashedToken = hash('sha256', $token);

        if (! hash_equals($record->token, $hashedToken)) {
            return false;
        }

        // Update user password
        $user = User::where('email', $email)->first();

        if ($user) {
            $user->password = Hash::make($password);
            $user->save();

            // Delete used token
            \DB::table('password_resets')->where('email', $email)->delete();

            return true;
        }

        return false;
    }

    /**
     * Check if too many attempts have been made.
     */
    public function tooManyAttempts(string $ipAddress, string $emailOrPhone): bool
    {
        $key = 'login_throttle:'.$ipAddress.':'.$emailOrPhone;

        return Cache::has($key);
    }

    /**
     * Record an authentication attempt.
     */
    public function recordAttempt(string $ipAddress, string $emailOrPhone): void
    {
        $key = 'login_throttle:'.$ipAddress.':'.$emailOrPhone;

        Cache::put($key, true, 60); // Lockout for 60 minutes
    }
}
