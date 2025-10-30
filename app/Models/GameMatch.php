<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameMatch extends Model {
  protected $fillable = ['mode','difficulty','rounds_count','status'];

  public function players(): HasMany
  {
    return $this->hasMany(MatchPlayer::class);
  }

  public function rounds(): HasMany
  {
    return $this->hasMany(Round::class);
  }
}
