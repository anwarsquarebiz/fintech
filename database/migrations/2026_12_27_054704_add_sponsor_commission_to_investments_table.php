<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The sponsor's yearly rate replaces their share of the
     * spread, because commission no longer depends on the money being lent.
     */
    public function up(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->decimal('sponsor_rate', 9, 6)->default(0)->after('annual_rate');
            $table->bigInteger('commission_units')->default(0)->after('returns_paid');
            $table->bigInteger('commission_paid')->default(0)->after('commission_units');
        });

        $borrowerRate = (float) DB::table('platform_settings')->value('borrower_rate');

        DB::table('investments')->orderBy('id')->each(function (object $investment) use ($borrowerRate): void {
            $spread = max(0, $borrowerRate - (float) $investment->annual_rate);

            DB::table('investments')->where('id', $investment->id)->update([
                'sponsor_rate' => round($spread * (float) $investment->sponsor_share / 100, 6),
            ]);
        });

        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn('sponsor_share');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->decimal('sponsor_share', 5, 2)->default(0)->after('annual_rate');
            $table->dropColumn(['sponsor_rate', 'commission_units', 'commission_paid']);
        });
    }
};
