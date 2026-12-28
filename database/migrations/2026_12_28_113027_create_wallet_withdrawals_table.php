<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The amount is stored in cents.
     */
    public function up(): void
    {
        Schema::table('investment_withdrawals', function (Blueprint $table) {
            $table->string('usdt_address', 42)->nullable()->after('amount');
        });

        Schema::create('wallet_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('amount');
            $table->string('usdt_address', 42);
            $table->string('status')->index();
            $table->string('transaction_hash', 66)->nullable()->unique();
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        DB::table('accounts')->insert([
            'type' => 'withdrawals',
            'balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('accounts')->where('type', 'withdrawals')->delete();

        Schema::dropIfExists('wallet_withdrawals');

        Schema::table('investment_withdrawals', function (Blueprint $table) {
            $table->dropColumn('usdt_address');
        });
    }
};
