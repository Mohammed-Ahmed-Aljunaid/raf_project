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
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('base_delivery_fee', 10, 2)->default(0.00)->after('delivery_fee');
            $table->decimal('extra_pickup_fees', 10, 2)->default(0.00)->after('base_delivery_fee');
            $table->integer('total_pickup_points')->default(1)->after('extra_pickup_fees');
            $table->string('delivery_otp', 6)->nullable()->after('completed_at');
            $table->text('cancelled_reason')->nullable()->after('delivery_otp');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_reason')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['cancelled_by']);
            $table->dropColumn([
                'base_delivery_fee',
                'extra_pickup_fees',
                'total_pickup_points',
                'delivery_otp',
                'cancelled_reason',
                'cancelled_by',
            ]);
        });
    }
};
