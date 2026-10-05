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
        Schema::create('pharmacy_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $table->string('status')->default('submitted'); // submitted, accepted_fully, accepted_partially, rejected, expired, cancelled
            $table->decimal('total_medicines_price', 12, 2)->default(0.00);
            $table->decimal('total_insurance_coverage', 12, 2)->default(0.00);
            $table->decimal('total_customer_share', 12, 2)->default(0.00);
            $table->timestamp('expires_at')->nullable();
            $table->text('general_notes')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['pharmacy_id', 'status']);
        });

        Schema::create('pharmacy_offer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_offer_id')->constrained('pharmacy_offers')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->string('availability_status')->default('available'); // available, partial, alternative, unavailable
            $table->integer('available_quantity')->default(0);
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->boolean('is_alternative')->default(false);
            $table->foreignId('suggested_alternative_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->string('alternative_description')->nullable();
            $table->date('expiration_date')->nullable();
            $table->boolean('is_insurance_covered')->default(false);
            $table->decimal('insurance_coverage_amount', 12, 2)->default(0.00);
            $table->decimal('customer_share_amount', 12, 2)->default(0.00);
            $table->text('pharmacist_notes')->nullable();
            $table->boolean('is_selected_by_customer')->default(false);
            $table->timestamps();

            $table->index(['pharmacy_offer_id', 'availability_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_offer_items');
        Schema::dropIfExists('pharmacy_offers');
    }
};
