<?php

namespace App\Models;

use App\Enums\QurbanAnimalType;
use App\Enums\SubmissionSource;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class QurbanSubmission extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'period_id',
        'reference_code',
        'receipt_code',
        'variant_key',
        'variant_name',
        'animal_type',
        'registration_mode',
        'target_animal_id',
        'contact_name',
        'contact_phone',
        'same_address',
        'primary_address',
        'items',
        'share_count',
        'estimated_total_amount',
        'payment_method',
        'payment_plan',
        'declared_payment_amount',
        'payment_proof_path',
        'status',
        'source',
        'reject_reason',
        'notes',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'animal_type' => QurbanAnimalType::class,
            'same_address' => 'boolean',
            'items' => 'array',
            'share_count' => 'integer',
            'estimated_total_amount' => 'integer',
            'declared_payment_amount' => 'integer',
            'status' => VerificationStatus::class,
            'source' => SubmissionSource::class,
            'verified_at' => 'datetime',
        ];
    }

    public function hasPaymentProof(): bool
    {
        return is_string($this->payment_proof_path) && $this->payment_proof_path !== '';
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function targetAnimal(): BelongsTo
    {
        return $this->belongsTo(QurbanAnimal::class, 'target_animal_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(QurbanParticipant::class)->orderBy('id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}