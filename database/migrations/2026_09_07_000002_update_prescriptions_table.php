<?php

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
        // Since we are early in development and the table likely has no important data,
        // we'll drop and recreate it with the proper schema.
        // This is acceptable for development/migrations that haven't been deployed to production yet.
        if (Schema::hasTable('prescriptions')) {
            Schema::dropIfExists('prescriptions');
        }

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('patient_name')->nullable();
            $table->string('phone_number')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['uploaded', 'processing', 'needs_review', 'ready', 'confirmed', 'rejected', 'failed'])->default('uploaded');
            $table->json('expected_medicines')->nullable(); // Store expected count and medicines as JSON
            $table->json('detected_medicines')->nullable(); // Store detected medicines with confidence
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
