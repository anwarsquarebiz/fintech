<?php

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
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('investor_rate', 5, 2)->default(10);
            $table->decimal('investor_rate_cap', 5, 2)->default(12);
            $table->decimal('borrower_rate', 5, 2)->default(18);
            $table->decimal('borrower_rate_cap', 5, 2)->default(24);
            $table->decimal('sponsor_share', 5, 2)->default(25);
            $table->timestamps();
        });

        DB::table('platform_settings')->insert([
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
