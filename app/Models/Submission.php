<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    protected $fillable = [
        'round_id',
        'user_id',
        'chosen_idx',
        'time_ms',
        'is_correct',
        'score_delta',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function round(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Round::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
