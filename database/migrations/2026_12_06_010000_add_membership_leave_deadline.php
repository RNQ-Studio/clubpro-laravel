<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('community_members', 'leave_at')) {
            Schema::table('community_members', function (Blueprint $table): void {
                $table->timestampTz('leave_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('community_members', 'leave_at')) {
            Schema::table('community_members', fn (Blueprint $table) => $table->dropColumn('leave_at'));
        }
    }
};
