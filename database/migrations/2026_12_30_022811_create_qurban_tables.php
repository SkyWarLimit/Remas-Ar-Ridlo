<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qurban_animals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->string('animal_code', 40);
            $table->string('animal_type', 20); // sapi, kambing, domba
            $table->unsignedTinyInteger('max_shares')->default(1); // 7 untuk sapi, 1 untuk kambing/domba
            $table->string('label', 120)->nullable();
            $table->decimal('estimated_weight_kg', 6, 2)->nullable();
            $table->unsignedBigInteger('price_amount')->nullable(); // privat pengurus
            $table->date('slaughter_date')->nullable();
            $table->string('status', 20)->default('registered'); // registered, paid, slaughtered, distributed, cancelled
            $table->text('notes')->nullable(); // privat pengurus
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['period_id', 'animal_code']);
            $table->index(['period_id', 'animal_type', 'status']);
        });

        Schema::create('qurban_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qurban_animal_id')->constrained('qurban_animals')->cascadeOnDelete();
            $table->string('participant_name', 150);
            $table->string('on_behalf_of', 200)->nullable();
            $table->string('phone', 30); // privat pengurus
            $table->text('address'); // privat pengurus
            $table->unsignedTinyInteger('share_count')->default(1);
            $table->unsignedBigInteger('payment_amount')->nullable(); // privat pengurus
            $table->string('payment_status', 20)->default('unpaid'); // unpaid, partial, paid
            $table->boolean('show_on_board')->default(true);
            $table->boolean('hide_address_on_board')->default(false);
            $table->text('notes')->nullable(); // privat pengurus
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['qurban_animal_id', 'payment_status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "qurban_animals" ENABLE ROW LEVEL SECURITY;');
            DB::statement('ALTER TABLE "qurban_participants" ENABLE ROW LEVEL SECURITY;');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qurban_participants');
        Schema::dropIfExists('qurban_animals');
    }
};