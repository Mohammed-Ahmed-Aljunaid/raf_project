<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('prescription_id')->nullable()->constrained()->onDelete('set null');
            $table->string('order_number')->unique(); // Human-readable order number
            $table->string('status', 50)->default(OrderStatus::Pending->value)->index();
            $table->string('payment_status', 50)->default(PaymentStatus::Pending->value)->index();
            $table->decimal('subtotal', 10, 2)->default(0.00); // Sum of items before delivery fee
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->decimal('base_delivery_fee', 10, 2)->default(0.00);
            $table->decimal('extra_pickup_fees', 10, 2)->default(0.00);
            $table->integer('total_pickup_points')->default(1);
            $table->decimal('total_amount', 10, 2)->default(0.00); // subtotal + delivery_fee
            $table->decimal('tax_amount', 10, 2)->default(0.00);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->json('insurance_coverage')->nullable(); // Details of insurance coverage

            // Address snapshot columns
            $table->string('address_label')->nullable();
            $table->string('address_governorate')->nullable();
            $table->string('address_district')->nullable();
            $table->text('address_description')->nullable();
            $table->string('address_landmark')->nullable();
            $table->text('address_notes')->nullable();
            $table->decimal('address_latitude', 10, 7)->nullable();
            $table->decimal('address_longitude', 10, 7)->nullable();
            $table->boolean('address_is_default')->nullable();

            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable(); // For pharmacy/driver/admin notes
            $table->string('delivery_otp', 6)->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('confirmed_at')->nullable(); // When pharmacy confirmed the order
            $table->timestamp('picked_up_at')->nullable(); // When driver picked up the order
            $table->timestamp('delivered_at')->nullable(); // When order was delivered to customer
            $table->timestamp('completed_at')->nullable(); // When customer rated/completed the order
            $table->timestamps();
            $table->softDeletes(); // For soft deletes

            // Indexes for common queries
            $table->index(['customer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
