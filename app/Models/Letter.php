<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    protected $fillable = [
        'period_id',
        'year',
        'sequence_no',
        'letter_number',
        'letter_type',
        'recipient',
        'subject',
        'payload',
        'file_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'sequence_no' => 'integer',
            'payload' => 'array',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}