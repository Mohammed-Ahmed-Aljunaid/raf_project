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
        Schema::create('delivery_task_medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_task_id')->constrained()->onDelete('cascade');
            $table->foreignId('order_item_id')->constrained()->onDelete('cascade');
            $table->integer('quantity_expected'); // Quantity that should be picked up
            $table->integer('quantity_actual')->nullable(); // Quantity actually picked up
            $table->boolean('is_verified')->default(false); // Whether medicine was verified at pickup
            $table->string('verification_notes')->nullable(); // Notes from verification
            $table->string('barcode_scanned')->nullable(); // Barcode scanned during verification
            $table->dateTime('verified_at')->nullable(); // When verification was completed
            $table->date('expiration_date')->nullable(); // Expiration date entered or scanned by driver
            $table->string('expiry_status')->default('valid'); // valid, near_expiry_review, expired_rejected
            $table->string('problem_reason')->nullable(); // wrong_medicine, wrong_concentration, damaged, expired, other
            $table->string('problem_image')->nullable(); // Photo attached by driver for issues
            $table->text('driver_notes')->nullable(); // Driver inspection notes
            $table->timestamps();
            $table->softDeletes();

            // Prevent duplicate entries for same order item in same delivery task
            $table->unique(['delivery_task_id', 'order_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_task_medicines');
    }
};
