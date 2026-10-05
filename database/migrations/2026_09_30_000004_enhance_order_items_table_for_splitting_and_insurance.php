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
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('pharmacy_id')->nullable()->after('order_id')->constrained('pharmacies')->nullOnDelete();
            $table->foreignId('medicine_id')->nullable()->after('pharmacy_id')->constrained('medicines')->nullOnDelete();
            $table->foreignId('pharmacy_offer_item_id')->nullable()->after('medicine_id')->constrained('pharmacy_offer_items')->nullOnDelete();
            $table->decimal('unit_price_before_insurance', 12, 2)->default(0.00)->after('quantity');
            $table->decimal('insurance_coverage_amount', 12, 2)->default(0.00)->after('unit_price_before_insurance');
            $table->decimal('customer_copay_amount', 12, 2)->default(0.00)->after('insurance_coverage_amount');
            $table->boolean('is_alternative')->default(false)->after('customer_copay_amount');
            $table->foreignId('original_medicine_id')->nullable()->after('is_alternative')->constrained('medicines')->nullOnDelete();
            $table->string('batch_number')->nullable()->after('original_medicine_id');
            $table->date('expiry_date')->nullable()->after('batch_number');
            $table->string('item_status')->default('pending')->after('expiry_date'); // pending, reserved, prepared, picked_up, delivered, cancelled
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['pharmacy_id']);
            $table->dropForeign(['medicine_id']);
            $table->dropForeign(['pharmacy_offer_item_id']);
            $table->dropForeign(['original_medicine_id']);

            $table->dropColumn([
                'pharmacy_id',
                'medicine_id',
                'pharmacy_offer_item_id',
                'unit_price_before_insurance',
                'insurance_coverage_amount',
                'customer_copay_amount',
                'is_alternative',
                'original_medicine_id',
                'batch_number',
                'expiry_date',
                'item_status',
            ]);
        });
    }
};
