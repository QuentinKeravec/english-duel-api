<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $fillable = ['user_id','xp','level','lifetime_xp','total_correct','total_wrong','best_streak','fastest_ms'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
