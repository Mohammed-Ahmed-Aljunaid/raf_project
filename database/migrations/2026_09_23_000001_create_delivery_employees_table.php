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
        Schema::create('delivery_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('employee_number')->unique();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('license_number')->nullable(); // Driver's license
            $table->string('vehicle_type')->nullable(); // motorcycle, car, van, etc.
            $table->string('vehicle_plate')->nullable();
            $table->boolean('is_available')->default(true); // Available for assignments
            $table->boolean('is_active')->default(true); // Employment status
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_employees');
    }
};
