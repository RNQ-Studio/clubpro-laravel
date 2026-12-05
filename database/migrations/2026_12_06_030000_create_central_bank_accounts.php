<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('central_bank_accounts')) {
            Schema::create('central_bank_accounts', function (Blueprint $table): void {
                $table->id();
                $table->text('details');
                $table->foreignId('updated_by')->constrained('users');
                $table->timestampTz('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('central_bank_accounts');
    }
};
