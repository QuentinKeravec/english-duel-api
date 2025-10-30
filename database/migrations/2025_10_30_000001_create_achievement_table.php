<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('achievements', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();           // ex: FIRST_BLOOD
            $t->string('title');                    // ex: 初勝利
            $t->string('description')->nullable();  // ex: 最初の正解
            $t->string('icon')->nullable();         // ex: '🏆' ou nom d’icône
            $t->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('achievement_id')->constrained()->cascadeOnDelete();
            $t->timestamp('unlocked_at');
            $t->unique(['user_id','achievement_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
    }
};
