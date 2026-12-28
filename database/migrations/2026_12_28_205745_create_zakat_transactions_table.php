<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zakat_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->string('receipt_code')->nullable()->unique(); // terbit saat verified
            $table->string('ledger_ref')->nullable()->index();    // ref buku besar fisik
            $table->string('muzakki_name');
            $table->string('phone')->nullable();
            $table->string('rt_rw')->nullable();
            $table->boolean('show_on_board')->default(false);
            $table->string('status')->default('pending')->index(); // pending, verified, rejected
            $table->string('source')->default('walk_in');          // walk_in, self_service
            $table->text('reject_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['period_id', 'status']);
            $table->index(['status', 'show_on_board']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zakat_transactions');
    }
};