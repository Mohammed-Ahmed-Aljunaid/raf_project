<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_offer_items', function (Blueprint $table) {
            $table->unsignedBigInteger('medicine_id')->nullable()->change();
            $table->string('medicine_name')->nullable()->after('medicine_id');
        });
    }

    public function down(): void
    {
        Schema::table('pharmacy_offer_items', function (Blueprint $table) {
            $table->dropColumn('medicine_name');
            $table->unsignedBigInteger('medicine_id')->nullable(false)->change();
        });
    }
};

