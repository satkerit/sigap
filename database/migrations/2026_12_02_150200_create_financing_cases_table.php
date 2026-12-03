<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financing_cases', function (Blueprint $table) {
            $table->id();
            $table->string('account_number', 30)->unique();
            $table->string('cif_number', 20);
            $table->string('debtor_name', 150);
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('pic_legal_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('akad_type', 50);
            $table->string('initial_category', 20);
            $table->decimal('os_pokok', 18, 2);
            $table->decimal('os_margin', 18, 2);
            $table->decimal('total_obligation', 18, 2);
            $table->string('status', 20)->default('OPEN');
            $table->date('target_completion_date')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'status']);
            $table->index('pic_legal_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financing_cases');
    }
};
