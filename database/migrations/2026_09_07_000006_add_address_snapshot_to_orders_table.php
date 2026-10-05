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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('address_label')->nullable();
            $table->string('address_governorate')->nullable();
            $table->string('address_district')->nullable();
            $table->text('address_description')->nullable();
            $table->string('address_landmark')->nullable();
            $table->text('address_notes')->nullable();
            $table->decimal('address_latitude', 10, 7)->nullable();
            $table->decimal('address_longitude', 10, 7)->nullable();
            $table->boolean('address_is_default')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'address_label',
                'address_governorate',
                'address_district',
                'address_description',
                'address_landmark',
                'address_notes',
                'address_latitude',
                'address_longitude',
                'address_is_default',
            ]);
        });
    }
};
