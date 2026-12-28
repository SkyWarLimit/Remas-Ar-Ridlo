<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoutineSchedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'schedule_type',
        'event_date',
        'start_time',
        'speaker_name',
        'imam_name',
        'muadzin_name',
        'topic',
        'location',
        'poster_path',
        'note',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}