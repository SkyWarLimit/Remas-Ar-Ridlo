<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventSession extends Model
{
    protected $fillable = [
        'event_id',
        'title',
        'session_date',
        'start_time',
        'end_time',
        'location',
        'speaker_name',
        'description',
        'extra_info',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'extra_info' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}