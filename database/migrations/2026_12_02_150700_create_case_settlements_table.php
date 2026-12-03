<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financing_case_id')->constrained('financing_cases')->cascadeOnDelete();
            $table->string('outcome_type', 30);
            $table->decimal('recovered_amount', 18, 2)->default(0);
            $table->decimal('cutloss_amount', 18, 2)->default(0);
            $table->date('settlement_date');
            $table->string('approval_status', 20)->default('PENDING');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('approval_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_settlements');
    }
};
