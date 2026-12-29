<?php

namespace App\Models;

use App\Enums\PeriodType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    protected $fillable = [
        'name',
        'type',
        'start_date',
        'end_date',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'type' => PeriodType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function zakatTransactions(): HasMany
    {
        return $this->hasMany(ZakatTransaction::class);
    }

    public function takjilDonations(): HasMany
    {
        return $this->hasMany(TakjilDonation::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
    
    public function qurbanAnimals(): HasMany
    {
    return $this->hasMany(QurbanAnimal::class);
    }
}

    