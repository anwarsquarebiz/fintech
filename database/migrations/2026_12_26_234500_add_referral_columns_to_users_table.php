<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 20)->nullable()->unique()->after('role');
            $table->foreignId('sponsor_id')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
        });

        DB::table('users')->where('role', 'sponsor')->pluck('id')->each(function (int $sponsorId): void {
            DB::table('users')->where('id', $sponsorId)->update(['referral_code' => Str::upper(Str::random(8))]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sponsor_id');
            $table->dropUnique(['referral_code']);
            $table->dropColumn('referral_code');
        });
    }
};
