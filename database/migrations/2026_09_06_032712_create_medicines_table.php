<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index(); // Medicine name (e.g., Panadol)
            $table->string('active_ingredient')->nullable(); // Active ingredient (e.g., Paracetamol)
            $table->string('concentration')->nullable(); // Strength (e.g., 500 mg)
            $table->string('dosage_form')->index(); // Form (tablet, capsule, syrup, etc.)
            $table->boolean('requires_prescription')->default(false); // Whether prescription is legally required
            $table->decimal('max_price', 10, 2)->nullable(); // Official maximum price ceiling in YR
            $table->string('manufacturer')->nullable(); // Manufacturer name
            $table->string('package_size')->nullable(); // Package size (e.g., 10 tablets)
            $table->text('description')->nullable(); // Additional description
            $table->string('image_url')->nullable(); // URL to medicine image
            $table->boolean('is_active')->default(true); // Whether medicine is active/available
            $table->timestamps();
            $table->softDeletes();

            // Indexes for search performance
            $table->index(['name', 'active_ingredient']);
            if (DB::getDriverName() !== 'sqlite') {
                $table->fulltext(['name', 'active_ingredient', 'manufacturer']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
