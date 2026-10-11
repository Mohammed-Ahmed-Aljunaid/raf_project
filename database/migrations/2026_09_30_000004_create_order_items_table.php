<?php

declare(strict_types=1);

use App\Enums\OrderSourceType;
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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('pharmacy_id')->nullable()->constrained('pharmacies')->nullOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->foreignId('pharmacy_offer_item_id')->nullable()->constrained('pharmacy_offer_items')->nullOnDelete();
            $table->foreignId('prescription_id')->nullable()->constrained()->onDelete('set null');

            $table->string('medicine_name');
            $table->string('concentration')->nullable();
            $table->string('pharmaceutical_form')->nullable();
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_price', 10, 2); // quantity * unit_price

            $table->decimal('unit_price_before_insurance', 12, 2)->default(0.00);
            $table->decimal('insurance_coverage_amount', 12, 2)->default(0.00);
            $table->decimal('customer_copay_amount', 12, 2)->default(0.00);
            $table->boolean('is_alternative')->default(false);
            $table->foreignId('original_medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->string('batch_number')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('item_status')->default('pending'); // pending, reserved, prepared, picked_up, delivered, cancelled

            $table->enum('source', OrderSourceType::values());
            $table->json('metadata')->nullable(); // For storing additional info like smart assistant confidence, etc.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
