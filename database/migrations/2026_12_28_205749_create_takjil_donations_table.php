<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('takjil_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->unsignedSmallInteger('ramadan_day'); // 1..30 (tanpa unique)
            $table->date('donation_date')->nullable();
            $table->string('donor_name');
            $table->string('phone')->nullable();
            $table->unsignedInteger('portion_count')->nullable();
            $table->text('menu_note')->nullable();
            $table->string('status')->default('pending')->index(); // pending, verified, rejected
            $table->string('source')->default('walk_in');          // walk_in, self_service
            $table->text('reject_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['period_id', 'ramadan_day', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('takjil_donations');
    }
};