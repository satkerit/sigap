<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('action_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resolution_strategy_id')->constrained('resolution_strategies')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('stage_code', 50);
            $table->string('stage_title', 150);
            $table->text('description')->nullable();
            $table->date('action_date');
            $table->date('next_action_date')->nullable();
            $table->decimal('legal_cost', 15, 2)->default(0);
            $table->timestamps();

            $table->index('next_action_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_logs');
    }
};
