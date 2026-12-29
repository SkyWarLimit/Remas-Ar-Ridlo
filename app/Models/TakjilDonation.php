<?php

namespace App\Models;

use App\Enums\SubmissionSource;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TakjilDonation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'period_id',
        'ramadan_day',
        'donation_date',
        'donor_name',
        'phone',
        'address',
        'portion_count',
        'menu_note',
        'delivery_method',
        'status',
        'source',
        'reject_reason',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'ramadan_day' => 'integer',
            'donation_date' => 'date',
            'portion_count' => 'integer',
            'status' => VerificationStatus::class,
            'source' => SubmissionSource::class,
            'verified_at' => 'datetime',
        ];
    }

    public function deliveryMethodLabel(): ?string
    {
        return match ($this->delivery_method) {
            'diantar_donatur' => 'Diantar Donatur',
            'diambil_panitia' => 'Diambil Panitia',
            default => null,
        };
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}