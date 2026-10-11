<?php

use App\Enums\UserStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            // From the spec (section 3): name, phone, password, governorate, district
            $table->string('name');
            $table->string('phone')->unique();

            $table->string('governorate');
            $table->string('district');

            // Email optional (useful for staff/admins later)
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();

            $table->string('password');

            // OTP fields (spec §3) – store hash, expiry, verification timestamp
            $table->string('otp_code_hash')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            // Status – defaults to Active but we’ll set Pending until phone verified
            $table->string('status')
                ->default(UserStatus::Active->value)
                ->index();

            $table->json('notification_preferences')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        // Laravel’s built‑in password‑reset and session tables (unchanged)
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
