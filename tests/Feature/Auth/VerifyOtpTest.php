<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifyOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function registerAndGetOtp(string $phone = '+967700000002'): array
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'مستخدم تجريبي',
            'phone'                 => $phone,
            'governorate'           => 'صنعاء',
            'district'              => 'التحرير',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        return [
            'phone'   => $phone,
            'dev_otp' => $res->json('data.dev_otp'),
        ];
    }

    /** OTP صحيح يُفعّل الحساب */
    public function test_correct_otp_verifies_phone(): void
    {
        $data = $this->registerAndGetOtp();

        $res = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'    => $data['phone'],
            'otp_code' => $data['dev_otp'],
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.phone_verified', true);
    }

    /** OTP خاطئ يُرفض */
    public function test_wrong_otp_fails(): void
    {
        $data = $this->registerAndGetOtp();

        $res = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'    => $data['phone'],
            'otp_code' => '000000',
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /** هاتف غير موجود يعيد 404 */
    public function test_unknown_phone_returns_404(): void
    {
        $res = $this->postJson('/api/v1/auth/verify-otp', [
            'phone'    => '+967799999999',
            'otp_code' => '123456',
        ]);

        $res->assertStatus(404);
    }
}