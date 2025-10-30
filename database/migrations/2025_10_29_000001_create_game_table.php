<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('game_matches', function (Blueprint $t) {
            $t->id();
            $t->enum('mode', ['ソロモード','1対1'])->default('ソロモード');
            $t->enum('difficulty', ['やさしい','難しい'])->index();
            $t->unsignedInteger('rounds_count');
            $t->enum('status',['待機中','対戦中','終了'])->default('待機中')->index();
            $t->timestamps();
        });

        Schema::create('match_players', function (Blueprint $t) {
            $t->id();
            $t->foreignId('game_match_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->integer('score')->default(0);
            $t->integer('streak')->default(0);
            $t->boolean('ready')->default(false);
            $t->timestamps();
            $t->unique(['game_match_id','user_id']);
        });

        Schema::create('rounds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('game_match_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('index'); // 1..N
            $t->foreignId('word_id')->constrained('words');
            $t->json('options'); // ["government","furniture"]
            $t->unsignedTinyInteger('correct_idx'); // 0|1
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
            $t->unique(['game_match_id','index']);
        });

        Schema::create('submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('round_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('chosen_idx');
            $t->integer('time_ms'); // calculé serveur
            $t->boolean('is_correct');
            $t->integer('score_delta');
            $t->timestamps();
            $t->unique(['round_id','user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('rounds');
        Schema::dropIfExists('match_players');
        Schema::dropIfExists('game_matches');
    }
};
