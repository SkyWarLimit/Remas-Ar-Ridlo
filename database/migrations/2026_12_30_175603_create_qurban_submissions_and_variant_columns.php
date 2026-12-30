<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qurban_animals', function (Blueprint $table): void {
            $table->string('variant_key', 60)->nullable()->after('animal_type');
            $table->string('variant_name', 120)->nullable()->after('variant_key');
            $table->index(['period_id', 'variant_key']);
        });

        Schema::create('qurban_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->string('reference_code', 30)->nullable()->unique();
            $table->string('receipt_code', 30)->nullable()->unique();

            $table->string('variant_key', 60);
            $table->string('variant_name', 120);
            $table->string('animal_type', 20); // sapi, kambing, domba
            $table->string('registration_mode', 20)->default('patungan'); // patungan, whole
            $table->foreignId('target_animal_id')->nullable()->constrained('qurban_animals')->nullOnDelete();

            // 1 penanggung jawab (privat pengurus)
            $table->string('contact_name', 150);
            $table->string('contact_phone', 30);
            $table->boolean('same_address')->default(true);
            $table->text('primary_address');

            // 1–7 shohibul qurban
            $table->json('items');
            $table->unsignedTinyInteger('share_count')->default(1);

            // Pembayaran (privat pengurus)
            $table->unsignedBigInteger('estimated_total_amount')->nullable();
            $table->string('payment_method', 20)->default('transfer'); // transfer, on_site
            $table->string('payment_plan', 20)->default('dp'); // dp, full, on_site
            $table->unsignedBigInteger('declared_payment_amount')->nullable();
            $table->string('payment_proof_path', 255)->nullable();

            $table->string('status', 20)->default('pending'); // pending, verified, rejected
            $table->string('source', 20)->default('self_service'); // self_service, walk_in
            $table->text('reject_reason')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['period_id', 'status']);
            $table->index(['period_id', 'animal_type', 'status']);
            $table->index(['target_animal_id']);
        });

        Schema::table('qurban_participants', function (Blueprint $table): void {
            $table->foreignId('qurban_submission_id')
                ->nullable()
                ->after('qurban_animal_id')
                ->constrained('qurban_submissions')
                ->nullOnDelete();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "qurban_submissions" ENABLE ROW LEVEL SECURITY;');
        }
    }

    public function down(): void
    {
        Schema::table('qurban_participants', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('qurban_submission_id');
        });

        Schema::dropIfExists('qurban_submissions');

        Schema::table('qurban_animals', function (Blueprint $table): void {
            $table->dropIndex(['period_id', 'variant_key']);
            $table->dropColumn(['variant_key', 'variant_name']);
        });
    }
};