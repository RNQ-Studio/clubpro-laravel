<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payouts', function (Blueprint $table): void {
            $table->foreignId('community_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Preserve personal withdrawal history when reverting the application.
        if (! DB::table('payouts')->whereNull('community_id')->exists()) {
            Schema::table('payouts', function (Blueprint $table): void {
                $table->foreignId('community_id')->nullable(false)->change();
            });
        }
    }
};
