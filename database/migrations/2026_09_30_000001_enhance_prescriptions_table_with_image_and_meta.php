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
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('user_id');
            $table->integer('estimated_medicine_count')->nullable()->after('image_path');
            $table->boolean('customer_count_not_sure')->default(false)->after('estimated_medicine_count');
            $table->text('pharmacist_review_notes')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn([
                'image_path',
                'estimated_medicine_count',
                'customer_count_not_sure',
                'pharmacist_review_notes',
            ]);
        });
    }
};
