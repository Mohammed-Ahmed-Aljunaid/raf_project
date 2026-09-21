<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            // المفتاح البرمجي، مثال: delivery.base_fee
            $table->string('key')->unique();

            // القيمة مخزّنة كنص دائماً (ليسهل تخزين أي نوع بيانات)
            $table->text('value')->nullable();

            // نوع القيمة لتحويلها برمجياً (string, integer, boolean, json)
            $table->string('type')->default('string');

            // تصنيف الإعدادات للعرض في لوحة التحكم (delivery, order, general)
            $table->string('group')->default('general')->index();

            // وصف عربي يظهر لمدير النظام
            $table->string('label')->nullable();

            // هل يُسمح بإرسال هذا الإعداد لتطبيق العميل/الفلاتر؟ (أمان)
            $table->boolean('is_public')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
