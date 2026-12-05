<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payout_fragments', 'bank_fee')) {
            Schema::table('payout_fragments', function (Blueprint $table): void {
                $table->unsignedBigInteger('bank_fee')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payout_fragments', 'bank_fee')) {
            Schema::table('payout_fragments', fn (Blueprint $table) => $table->dropColumn('bank_fee'));
        }
    }
};
