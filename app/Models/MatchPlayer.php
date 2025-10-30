<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchPlayer extends Model {
  protected $fillable = ['game_match_id','user_id','score','streak','ready'];

  public function match(): BelongsTo
  {
    return $this->belongsTo(GameMatch::class);
  }

  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class);
  }
}
