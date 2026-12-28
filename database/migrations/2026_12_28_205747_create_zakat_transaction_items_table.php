<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zakat_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zakat_transaction_id')->constrained('zakat_transactions')->cascadeOnDelete();
            $table->string('category');       // zakat_fitrah, zakat_mal, fidyah, infaq, sedekah
            $table->string('payment_medium'); // beras, uang
            $table->unsignedInteger('qty')->nullable();
            $table->decimal('rice_kg', 8, 2)->nullable();
            $table->unsignedBigInteger('cash_amount')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['category', 'payment_medium']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zakat_transaction_items');
    }
};