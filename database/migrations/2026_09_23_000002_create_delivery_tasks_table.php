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
        Schema::create('delivery_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('delivery_employee_id')->nullable()->constrained()->onDelete('set null');
            $table->string('status', 50)->default('assigned')->index();
            $table->dateTime('pickup_started_at')->nullable();
            $table->dateTime('pickup_completed_at')->nullable();
            $table->dateTime('out_for_delivery_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->json('pickup_locations')->nullable(); // Array of pharmacy locations to visit
            $table->json('delivery_location')->nullable(); // Customer delivery location
            $table->string('otp')->nullable(); // One-time password for delivery confirmation
            $table->timestamps();
            $table->softDeletes();

            // Indexes for common queries
            $table->index(['status', 'delivery_employee_id']);
            $table->index(['order_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_tasks');
    }
};
