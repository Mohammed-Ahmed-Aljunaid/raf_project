<?php

declare(strict_types=1);

use App\Enums\PrescriptionStatus;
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
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('image_path')->nullable();
            $table->integer('estimated_medicine_count')->nullable();
            $table->boolean('customer_count_not_sure')->default(false);
            $table->string('patient_name')->nullable();
            $table->string('phone_number')->nullable();
            $table->text('notes')->nullable();
            $table->text('pharmacist_review_notes')->nullable();
            $table->json('analysis_results')->nullable();
            $table->string('status', 50)->default(PrescriptionStatus::Uploaded->value)->index();
            $table->json('expected_medicines')->nullable();
            $table->json('detected_medicines')->nullable();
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
