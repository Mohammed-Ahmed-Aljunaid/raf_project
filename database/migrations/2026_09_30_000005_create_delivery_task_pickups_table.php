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
        Schema::create('delivery_task_pickups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_task_id')->constrained('delivery_tasks')->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $table->integer('stop_sequence')->default(1);
            $table->string('status')->default('pending'); // pending, arrived, verified, completed, failed
            $table->string('handover_verification_code', 10)->nullable(); // PIN or code between driver and pharmacy
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('problem_notes')->nullable();
            $table->timestamps();

            $table->index(['delivery_task_id', 'status']);
            $table->index(['pharmacy_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_task_pickups');
    }
};
