<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. All money is stored in cents.
     */
    public function up(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('borrowing_limit')->default(10_000_000)->after('investment_lock_days');
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('amount');
            $table->bigInteger('principal')->default(0);
            $table->decimal('annual_rate', 5, 2);
            $table->string('status')->index();
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->date('started_on')->nullable();
            $table->date('last_accrued_on')->nullable();
            $table->date('next_due_on')->nullable();
            $table->bigInteger('accrued_units')->default(0);
            $table->bigInteger('interest_due')->default(0);
            $table->bigInteger('interest_paid')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');

        Schema::table('platform_settings', function (Blueprint $table) {
            $table->dropColumn('borrowing_limit');
        });
    }
};
