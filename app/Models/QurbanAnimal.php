<?php

namespace App\Models;

use App\Enums\QurbanAnimalStatus;
use App\Enums\QurbanAnimalType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class QurbanAnimal extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'period_id',
        'animal_code',
        'animal_type',
        'variant_key',
        'variant_name',
        'max_shares',
        'label',
        'estimated_weight_kg',
        'price_amount',
        'slaughter_date',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'animal_type' => QurbanAnimalType::class,
            'max_shares' => 'integer',
            'estimated_weight_kg' => 'decimal:2',
            'price_amount' => 'integer',
            'slaughter_date' => 'date',
            'status' => QurbanAnimalStatus::class,
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(QurbanParticipant::class)->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(QurbanSubmission::class, 'target_animal_id')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}