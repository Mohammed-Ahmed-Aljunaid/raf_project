<?php

declare(strict_types=1);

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
        // 1. فهارس جغرافية مركبة لسرعة استعلامات المسافات والبحث اللحظي بالـ GPS
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->index(['latitude', 'longitude', 'order_acceptance'], 'pharmacies_geo_active_idx');
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->index(['latitude', 'longitude'], 'customer_addresses_geo_idx');
        });

        // 2. ترقية سجل التدقيق الزمني لتتبع انتقال حالات الطلب بدقة SRA (FR-066)
        Schema::table('order_audits', function (Blueprint $table) {
            $table->string('actor_role', 50)->nullable()->after('user_id')->index();
            $table->string('from_status', 50)->nullable()->after('action')->index();
            $table->string('to_status', 50)->nullable()->after('from_status')->index();
        });

        // 3. دعم ربط الشكوى بصنف دوائي محدد عند وجود تلف جزئي أو استبدال (FR-065)
        Schema::table('complaints', function (Blueprint $table) {
            $table->foreignId('order_item_id')
                ->nullable()
                ->after('order_id')
                ->constrained('order_items')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropIndex('pharmacies_geo_active_idx');
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropIndex('customer_addresses_geo_idx');
        });

        Schema::table('order_audits', function (Blueprint $table) {
            $table->dropColumn(['actor_role', 'from_status', 'to_status']);
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_item_id');
        });
    }
};

