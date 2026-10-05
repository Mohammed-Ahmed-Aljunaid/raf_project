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
        Schema::create('insurance_coverages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_id')->constrained()->onDelete('cascade');
            $table->string('medication_name');
            $table->string('generic_name')->nullable();
            $table->string('brand_name')->nullable();
            $table->decimal('coverage_percentage', 5, 2)->default(0.00); // e.g., 80.00 for 80%
            $table->decimal('copay_amount', 10, 2)->default(0.00); // Fixed copay
            $table->boolean('deductible_applicable')->default(false);
            $table->boolean('prior_authorization_required')->default(false);
            $table->boolean('step_therapy_required')->default(false);
            $table->integer('quantity_limit')->nullable();
            $table->string('quantity_limit_unit')->nullable(); // e.g., 'tablets', 'ml', 'days'
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insurance_coverages');
    }
};
