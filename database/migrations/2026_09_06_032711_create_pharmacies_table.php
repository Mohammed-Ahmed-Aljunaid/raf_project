<?php

declare(strict_types=1);

use App\Enums\PharmacyStatus;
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
        Schema::create('pharmacies', function (Blueprint $table) {
            $table->id();

            // الحساب ومعلومات التواصل
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('password');

            // العنوان والموقع الجغرافي
            $table->string('governorate');
            $table->string('district');
            $table->text('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            // بيانات الترخيص والاعتماد
            $table->string('license_number')->unique();
            $table->date('license_issued_at');
            $table->date('license_expires_at');
            $table->string('license_file')->nullable();

            // شبكات التأمين وحالة الحساب
            $table->text('insurance_networks')->nullable();
            $table->string('status', 50)
                ->default(PharmacyStatus::UnderReview->value)
                ->index();

            // ساعات العمل وقبول الطلبات
            $table->json('working_hours')->nullable()->comment('Working hours in JSON format');
            $table->boolean('order_acceptance')->default(true)->comment('Whether the pharmacy is currently accepting orders');

            // الملاحظات الإدارية وسبب الرفض والاعتماد
            $table->text('rejection_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('approved_at')->nullable();

            // حقول التحقق من رقم الهاتف (OTP)
            $table->string('otp_code_hash')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacies');
    }
};
