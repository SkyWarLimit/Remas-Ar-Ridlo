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
        'address',
        'hide_address_on_board',
        'show_on_board',
        'status',
        'source',
        'payment_proof_path',
        'reject_reason',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected $hidden = [
        'payment_proof_path',
    ];

    protected function casts(): array
    {
        return [
            'show_on_board' => 'boolean',
            'hide_address_on_board' => 'boolean',
            'status' => VerificationStatus::class,
            'source' => SubmissionSource::class,
            'verified_at' => 'datetime',
        ];
    }

    public function displayName(): string
    {
        return $this->show_on_board ? $this->muzakki_name : 'Hamba Allah';
    }

    public function displayAddress(): ?string
    {
        if ($this->hide_address_on_board) {
            return null;
        }

        $address = trim((string) ($this->address ?? ''));

        return $address === '' ? null : $address;
    }

    public function hasPaymentProof(): bool
    {
        return is_string($this->payment_proof_path) && $this->payment_proof_path !== '';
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