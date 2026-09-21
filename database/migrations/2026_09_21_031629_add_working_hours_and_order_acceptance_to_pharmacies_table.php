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
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->json('working_hours')->nullable()->comment('Working hours in JSON format, e.g., {"monday": {"open": "09:00", "close": "21:00"}, ...}');
            $table->boolean('order_acceptance')->default(true)->comment('Whether the pharmacy is currently accepting orders');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropColumn(['working_hours', 'order_acceptance']);
        });
    }
};
