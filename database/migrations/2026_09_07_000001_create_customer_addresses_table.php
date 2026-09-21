<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('label'); // e.g., home, work, parents' home
            $table->string('governorate');
            $table->string('district');
            $table->text('description')->nullable();
            $table->string('landmark')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // Ensure only one default address per user (partial index)
        // MySQL syntax for partial index: UNIQUE INDEX name (columns) WHERE condition
        DB::statement("ALTER TABLE customer_addresses ADD UNIQUE INDEX customer_addresses_user_default_unique (user_id, is_default) WHERE is_default = 1");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the partial index
        DB::statement("ALTER TABLE customer_addresses DROP INDEX customer_addresses_user_default_unique");
        Schema::dropIfExists('customer_addresses');
    }
};