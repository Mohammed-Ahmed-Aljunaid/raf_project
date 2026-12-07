<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            if (! Schema::hasColumn('medicines', 'spl_set_id')) {
                $table->string('spl_set_id', 64)->nullable()->index()->after('image_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            if (Schema::hasColumn('medicines', 'spl_set_id')) {
                $table->dropIndex(['spl_set_id']);
                $table->dropColumn('spl_set_id');
            }
        });
    }
};

