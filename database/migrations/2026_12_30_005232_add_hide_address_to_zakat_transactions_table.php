<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zakat_transactions', function (Blueprint $table) {
            $table->boolean('hide_address_on_board')->default(false)->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('zakat_transactions', function (Blueprint $table) {
            $table->dropColumn('hide_address_on_board');
        });
    }
};