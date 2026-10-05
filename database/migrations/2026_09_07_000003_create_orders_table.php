<?php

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
            $table->enum('status', OrderStatus::values())->default(OrderStatus::Pending->value);
            $table->enum('payment_status', PaymentStatus::values())->default(PaymentStatus::Pending->value);
            $table->decimal('subtotal', 10, 2)->default(0.00); // Sum of items before delivery fee
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2)->default(0.00); // subtotal + delivery_fee
            $table->decimal('tax_amount', 10, 2)->default(0.00);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->json('insurance_coverage')->nullable(); // Details of insurance coverage
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable(); // For pharmacy/driver/admin notes
            $table->timestamp('confirmed_at')->nullable(); // When pharmacy confirmed the order
            $table->timestamp('picked_up_at')->nullable(); // When driver picked up the order
            $table->timestamp('delivered_at')->nullable(); // When order was delivered to customer
            $table->timestamp('completed_at')->nullable(); // When customer rated/completed the order
            $table->timestamps();
            $table->softDeletes(); // For soft deletes

            // Indexes for common queries
            $table->index(['customer_id', 'status']);
            $table->index(['status']);
            $table->index(['payment_status']);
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
