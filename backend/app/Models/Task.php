<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Task extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'type',
        'activity_date',
        'start_time',
        'end_time',
        'deadline',
        'priority',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function closingNote(): HasOne
    {
        return $this->hasOne(TaskClosingNote::class);
    }
}