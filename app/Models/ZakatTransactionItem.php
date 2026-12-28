<?php

namespace App\Models;

use App\Enums\PaymentMedium;
use App\Enums\ZakatCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZakatTransactionItem extends Model
{
    protected $fillable = [
        'zakat_transaction_id',
        'category',
        'payment_medium',
        'qty',
        'rice_kg',
        'cash_amount',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'category' => ZakatCategory::class,
            'payment_medium' => PaymentMedium::class,
            'qty' => 'integer',
            'rice_kg' => 'decimal:2',
            'cash_amount' => 'integer',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(ZakatTransaction::class, 'zakat_transaction_id');
    }
}