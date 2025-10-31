<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SoloController;
use App\Http\Controllers\RoundController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatsController;

Route::prefix('auth')->group(function() {
  Route::post('/login',[AuthController::class,'login']);
  Route::post('/logout',[AuthController::class,'logout'])->middleware('auth:sanctum');
});

Route::middleware('auth:sanctum')->group(function() {
  Route::get('/me',[AuthController::class,'me']);
  Route::get('/me/profile', [StatsController::class,'profile']);      // niveau, xp, progress
  Route::get('/me/achievements', [StatsController::class,'achievements']);
  Route::get('/me/stats', [StatsController::class,'stats']);
  Route::get('me/achievements/progress', [StatsController::class,'achievementsProgress']);

  Route::post('/solo/start',[SoloController::class,'start']);
  Route::post('/rounds/{round}/answer',[RoundController::class,'answer'])->whereNumber('round');
});
