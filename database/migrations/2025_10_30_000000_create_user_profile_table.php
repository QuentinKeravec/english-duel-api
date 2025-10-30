<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('user_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->integer('xp')->default(0);
            $t->unsignedInteger('level')->default(1);
            $t->unsignedBigInteger('lifetime_xp')->default(0);
            $t->unsignedInteger('total_correct')->default(0);
            $t->unsignedInteger('total_wrong')->default(0);
            $t->unsignedInteger('best_streak')->default(0);
            $t->unsignedInteger('fastest_ms')->nullable();
            $t->timestamps();
            $t->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('user_profiles');
    }
};
