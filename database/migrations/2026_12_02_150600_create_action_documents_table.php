<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('action_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_log_id')->constrained('action_logs')->cascadeOnDelete();
            $table->string('doc_type', 50);
            $table->string('file_name', 255);
            $table->string('file_path', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_documents');
    }
};
