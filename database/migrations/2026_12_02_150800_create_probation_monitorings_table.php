<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('probation_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financing_case_id')->constrained('financing_cases')->cascadeOnDelete();
            $table->unsignedTinyInteger('month_no');
            $table->boolean('is_paid')->default(false);
            $table->date('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['financing_case_id', 'month_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('probation_monitorings');
    }
};
