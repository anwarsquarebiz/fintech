<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The amount is stored in cents, the coin amount as text to keep it exact.
     */
    public function up(): void
    {
        Schema::create('investment_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('investment_id')->nullable()->constrained()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->string('status')->index();
            $table->string('gateway_id', 64)->nullable()->unique();
            $table->string('pay_currency', 32);
            $table->string('pay_amount', 64)->nullable();
            $table->string('pay_address')->nullable();
            $table->string('pay_memo')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investment_payments');
    }
};
