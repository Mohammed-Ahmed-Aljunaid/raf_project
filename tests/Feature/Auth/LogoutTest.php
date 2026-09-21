<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function getToken(string $phone = '+967700000006'): string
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

        return $this->postJson('/api/v1/auth/login', [
            'phone'    => $phone,
            'password' => 'Password123!',
        ])->json('data.token');
    }

    /** Logout بدون توكن يعيد 401 */
    public function test_logout_without_token_returns_401(): void
    {
        $res = $this->postJson('/api/v1/auth/logout');

        $res->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    /** Logout بتوكن صالح ينجح */
    public function test_logout_with_valid_token_succeeds(): void
    {
        $token = $this->getToken();

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout');

        $res->assertOk()
            ->assertJsonPath('success', true);
    }

    /** بعد Logout لا يمكن استخدام نفس التوكن */
    public function test_token_is_invalid_after_logout(): void
    {
        $token = $this->getToken('+967700000007');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout');

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout');

        $res->assertStatus(401);
    }
}