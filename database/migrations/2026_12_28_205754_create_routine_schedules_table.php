<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routine_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('schedule_type'); // pengajian_ahad_subuh, pengajian_ahad_maghrib, khotib_jumat
            $table->date('event_date');
            $table->time('start_time')->nullable();
            $table->string('speaker_name')->nullable();
            $table->string('imam_name')->nullable();
            $table->string('muadzin_name')->nullable();
            $table->string('topic')->nullable();
            $table->string('location')->nullable();
            $table->string('poster_path')->nullable();
            $table->text('note')->nullable();
            $table->string('status')->default('draft'); // draft, published, cancelled
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['schedule_type', 'event_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routine_schedules');
    }
};