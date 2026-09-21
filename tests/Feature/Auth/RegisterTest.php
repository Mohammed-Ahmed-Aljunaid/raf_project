<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name'                  => 'أحمد محمد',
            'phone'                 => '+967700000001',
            'governorate'           => 'صنعاء',
            'district'              => 'التحرير',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
        ], $overrides);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /** تسجيل ناجح يعيد 201 + dev_otp في debug */
    public function test_customer_can_register_successfully(): void
    {
        $res = $this->postJson('/api/v1/auth/register', $this->validPayload());

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => ['user', 'otp_expires_at', 'dev_otp'],
            ]);
    }

    /** لا يمكن تسجيل نفس الهاتف مرتين */
    public function test_duplicate_phone_fails(): void
    {
        $this->postJson('/api/v1/auth/register', $this->validPayload());

        $res = $this->postJson('/api/v1/auth/register', $this->validPayload());

        $res->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.phone.0', 'رقم الهاتف مسجّل مسبقاً.');
    }

    /** الهاتف بصيغة خاطئة يُرفض */
    public function test_invalid_phone_format_fails(): void
    {
        $res = $this->postJson('/api/v1/auth/register', $this->validPayload([
            'phone' => '0700000001', // بدون +967
        ]));

        $res->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /** كلمة مرور قصيرة تُرفض */
    public function test_short_password_fails(): void
    {
        $res = $this->postJson('/api/v1/auth/register', $this->validPayload([
            'password'              => '123',
            'password_confirmation' => '123',
        ]));

        $res->assertStatus(422);
    }

    /** الحقول المطلوبة فارغة تُرفض */
    public function test_empty_required_fields_fail(): void
    {
        $res = $this->postJson('/api/v1/auth/register', []);

        $res->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}