<?php

namespace Database\Seeders;

use App\Models\Achievement;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        $defs = [
            ['code'=>'FIRST_BLOOD','title'=>'初勝利','description'=>'最初の正解を達成','icon'=>'🥉'],
            ['code'=>'SPRINTER','title'=>'瞬速','description'=>'1秒以内で正解','icon'=>'⚡'],
            ['code'=>'STREAK_5','title'=>'連勝×5','description'=>'正解を5連続','icon'=>'🔥'],
            ['code'=>'PERFECT_10','title'=>'完璧主義','description'=>'10問連続で全問正解','icon'=>'💯'],
        ];
        foreach ($defs as $d) {
            Achievement::updateOrCreate(['code' => $d['code']], $d);
        }
    }
}
