<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collaterals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financing_case_id')->constrained('financing_cases')->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('certificate_no', 100)->nullable();
            $table->decimal('market_value', 18, 2)->default(0);
            $table->decimal('liquidation_value', 18, 2)->default(0);
            $table->boolean('is_ayda')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collaterals');
    }
};
