<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addZakatAddress = ! Schema::hasColumn('zakat_transactions', 'address');
        $addZakatHideAddress = ! Schema::hasColumn('zakat_transactions', 'hide_address_on_board');
        $addZakatProof = ! Schema::hasColumn('zakat_transactions', 'payment_proof_path');

        if ($addZakatAddress || $addZakatHideAddress || $addZakatProof) {
            Schema::table('zakat_transactions', function (Blueprint $table) use ($addZakatAddress, $addZakatHideAddress, $addZakatProof) {
                if ($addZakatAddress) {
                    $table->text('address')->nullable();
                }
                if ($addZakatHideAddress) {
                    $table->boolean('hide_address_on_board')->default(false);
                }
                if ($addZakatProof) {
                    $table->string('payment_proof_path')->nullable();
                }
            });
        }

        $addTakjilAddress = ! Schema::hasColumn('takjil_donations', 'address');
        $addTakjilDelivery = ! Schema::hasColumn('takjil_donations', 'delivery_method');

        if ($addTakjilAddress || $addTakjilDelivery) {
            Schema::table('takjil_donations', function (Blueprint $table) use ($addTakjilAddress, $addTakjilDelivery) {
                if ($addTakjilAddress) {
                    $table->text('address')->nullable();
                }
                if ($addTakjilDelivery) {
                    $table->string('delivery_method', 30)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Sengaja dikosongkan agar rollback tidak ikut menghapus kolom yang mungkin sudah ada dari migrasi Batch 1.
    }
};