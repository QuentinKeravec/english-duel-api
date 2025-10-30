<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Round extends Model {
  protected $fillable = ['game_match_id','index','word_id','options','correct_idx','starts_at','ends_at'];
  protected $casts = ['options'=>'array','starts_at'=>'datetime','ends_at'=>'datetime'];

  public function match(): BelongsTo
  {
    return $this->belongsTo(GameMatch::class);
  }

  public function word(): BelongsTo
  {
    return $this->belongsTo(Word::class);
  }
}
