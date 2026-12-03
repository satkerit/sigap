<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL tidak otomatis memberi index pada kolom foreign key.
        Schema::table('action_logs', function (Blueprint $table) {
            $table->index('created_by');
            $table->index('resolution_strategy_id');
        });

        Schema::table('resolution_strategies', function (Blueprint $table) {
            $table->index('financing_case_id');
        });

        Schema::table('case_settlements', function (Blueprint $table) {
            $table->index('financing_case_id');
        });

        Schema::table('action_documents', function (Blueprint $table) {
            $table->index('action_log_id');
        });

        Schema::table('financing_cases', function (Blueprint $table) {
            $table->index('cif_number');
            $table->index('created_at');
            $table->index('target_completion_date');
        });
    }

    public function down(): void
    {
        Schema::table('financing_cases', function (Blueprint $table) {
            $table->dropIndex(['cif_number']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['target_completion_date']);
        });

        Schema::table('action_documents', function (Blueprint $table) {
            $table->dropIndex(['action_log_id']);
        });

        Schema::table('case_settlements', function (Blueprint $table) {
            $table->dropIndex(['financing_case_id']);
        });

        Schema::table('resolution_strategies', function (Blueprint $table) {
            $table->dropIndex(['financing_case_id']);
        });

        Schema::table('action_logs', function (Blueprint $table) {
            $table->dropIndex(['created_by']);
            $table->dropIndex(['resolution_strategy_id']);
        });
    }
};
