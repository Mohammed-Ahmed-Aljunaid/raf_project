<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function registerAndVerify(string $phone = '+967700000003'): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'مستخدم',
            'phone'                 => $phone,
            'governorate'           => 'صنعاء',
            'district'              => 'التحرير',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $otp = $res->json('data.dev_otp');

        $this->postJson('/api/v1/auth/verify-otp', [
            'phone'    => $phone,
            'otp_code' => $otp,
        ]);
    }

    /** تسجيل دخول ناجح يعيد token */
    public function test_login_returns_token_after_verification(): void
    {
        $this->registerAndVerify();

        $res = $this->postJson('/api/v1/auth/login', [
            'phone'    => '+967700000003',
            'password' => 'Password123!',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    /** لا يمكن الدخول قبل التحقق من الهاتف */
    public function test_login_fails_without_phone_verification(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'مستخدم',
            'phone'                 => '+967700000004',
            'governorate'           => 'صنعاء',
            'district'              => 'التحرير',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $res = $this->postJson('/api/v1/auth/login', [
            'phone'    => '+967700000004',
            'password' => 'Password123!',
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /** كلمة مرور خاطئة تُرفض */
    public function test_wrong_password_fails(): void
    {
        $this->registerAndVerify('+967700000005');

        $res = $this->postJson('/api/v1/auth/login', [
            'phone'    => '+967700000005',
            'password' => 'WrongPassword!',
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}