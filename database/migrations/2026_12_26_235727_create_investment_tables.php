<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. All money is stored in cents.
     */
    public function up(): void
    {
        Schema::table('ledger_transactions', function (Blueprint $table) {
            $table->nullableMorphs('source');
        });

        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('amount');
            $table->bigInteger('principal');
            $table->decimal('annual_rate', 5, 2);
            $table->decimal('sponsor_share', 5, 2);
            $table->date('started_on');
            $table->date('locked_until');
            $table->date('last_accrued_on');
            $table->date('next_payout_on');
            $table->bigInteger('accrued_units')->default(0);
            $table->bigInteger('returns_paid')->default(0);
            $table->timestamp('closed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('investment_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investment_id')->constrained()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->string('status')->index();
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        foreach (['pool', 'platform'] as $type) {
            DB::table('accounts')->insert(['type' => $type, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investment_withdrawals');
        Schema::dropIfExists('investments');

        Schema::table('ledger_transactions', function (Blueprint $table) {
            $table->dropMorphs('source');
        });

        DB::table('accounts')->whereIn('type', ['pool', 'platform'])->delete();
    }
};
