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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('provider', ['jeeb', 'kuraimi', 'one_cash', 'floosak', 'jawwal_pay', 'cash', 'other']);
            $table->string('account_number'); // e.g., phone number or wallet ID
            $table->decimal('balance', 10, 2)->default(0.00);
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['user_id', 'provider']);
            $table->unique(['user_id', 'provider']); // One wallet per provider per user
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
