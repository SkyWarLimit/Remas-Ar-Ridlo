<?php

namespace App\Models;

use App\Enums\SubmissionSource;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ZakatTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'period_id',
        'receipt_code',
        'ledger_ref',
        'muzakki_name',
        'phone',
        'rt_rw',
        'show_on_board',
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
            'show_on_board' => 'boolean',
            'status' => VerificationStatus::class,
            'source' => SubmissionSource::class,
            'verified_at' => 'datetime',
        ];
    }

    public function displayName(): string
    {
        return $this->show_on_board ? $this->muzakki_name : 'Hamba Allah';
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ZakatTransactionItem::class);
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