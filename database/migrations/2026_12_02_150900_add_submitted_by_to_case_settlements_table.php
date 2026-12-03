<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('case_settlements', function (Blueprint $table) {
            $table->foreignId('submitted_by')
                ->nullable()
                ->after('approved_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->index('submitted_by');
        });
    }

    public function down(): void
    {
        Schema::table('case_settlements', function (Blueprint $table) {
            $table->dropIndex(['submitted_by']);
            $table->dropConstrainedForeignId('submitted_by');
        });
    }
};
