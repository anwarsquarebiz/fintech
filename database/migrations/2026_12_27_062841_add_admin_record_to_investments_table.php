<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. These are filled only when an admin adds the investment.
     */
    public function up(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->foreignId('recorded_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('payment_reference', 64)->nullable()->unique()->after('recorded_by');
            $table->string('admin_note')->nullable()->after('payment_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropUnique(['payment_reference']);
            $table->dropColumn(['payment_reference', 'admin_note']);
        });
    }
};
