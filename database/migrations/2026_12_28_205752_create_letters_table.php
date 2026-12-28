<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->nullable()->constrained('periods')->nullOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence_no');
            $table->string('letter_number')->unique();
            $table->string('letter_type');
            $table->string('recipient');
            $table->string('subject');
            $table->jsonb('payload')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['year', 'letter_type', 'sequence_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};