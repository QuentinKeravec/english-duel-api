<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Word extends Model {
  protected $fillable = ['jp','meanings_en','jlpt_level'];
  protected $casts = ['meanings_en' => 'array'];
}
