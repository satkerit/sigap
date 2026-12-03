<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financing_case_id')->constrained('financing_cases')->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('principal_amount', 18, 2)->default(0);
            $table->decimal('margin_amount', 18, 2)->default(0);
            $table->string('reference_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['financing_case_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_payments');
    }
};
