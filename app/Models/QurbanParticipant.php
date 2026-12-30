<?php

namespace App\Models;

use App\Enums\QurbanPaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QurbanParticipant extends Model
{
    protected $fillable = [
        'qurban_animal_id',
        'qurban_submission_id',
        'participant_name',
        'on_behalf_of',
        'phone',
        'address',
        'share_count',
        'payment_amount',
        'payment_status',
        'show_on_board',
        'hide_address_on_board',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'share_count' => 'integer',
            'payment_amount' => 'integer',
            'payment_status' => QurbanPaymentStatus::class,
            'show_on_board' => 'boolean',
            'hide_address_on_board' => 'boolean',
        ];
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(QurbanAnimal::class, 'qurban_animal_id');
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(QurbanSubmission::class, 'qurban_submission_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}