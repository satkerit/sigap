<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resolution_strategies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financing_case_id')->constrained('financing_cases')->cascadeOnDelete();
            $table->string('category', 20);
            $table->string('method', 30);
            $table->string('court_case_no', 100)->nullable();
            $table->string('court_name', 150)->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->date('started_at');
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resolution_strategies');
    }
};
