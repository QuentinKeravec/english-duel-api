<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Http\Request;

class StatsController extends Controller {
    public function profile(Request $r) {
        $p = $r->user()->profile()->firstOrCreate([], ['xp'=>0,'level'=>1,'lifetime_xp'=>0]);

        return response()->json([
          'level'=>$p->level, 'xp'=>$p->xp,
          'progress'=>\App\Services\Leveling::progress($p->xp),
          'best_streak'=>$p->best_streak, 'fastest_ms'=>$p->fastest_ms,
        ]);
    }

    public function achievements(Request $r) {
        $u = $r->user();
        $owned = $u->achievements()->orderBy('user_achievements.unlocked_at','desc')->get();
        $all   = \App\Models\Achievement::orderBy('id')->get();
        return response()->json([
          'owned'=>$owned, 'all'=>$all,
        ]);
    }

    public function stats(Request $r) {
        $u = $r->user();
        $p = $u->profile()->firstOrCreate([]);
        // Exemples d’agrégats à partir de submissions
        $subs = Submission::where('user_id',$u->id);
        $played = $subs->count();
        $acc = $played ? round($subs->where('is_correct',1)->count() * 100 / $played, 1) : 0;
        $avgMs = $played ? (int)round($subs->avg('time_ms')) : null;

        return response()->json([
          'played'=>$played,
          'accuracy_pct'=>$acc,
          'avg_time_ms'=>$avgMs,
          'best_streak'=>$p->best_streak,
          'fastest_ms'=>$p->fastest_ms,
          'total_correct'=>$p->total_correct,
          'total_wrong'=>$p->total_wrong,
        ]);
    }

    public function achievementsProgress(Request $r)
    {
        $u = $r->user();
        $p = $u->profile()->firstOrCreate([], ['xp'=>0,'level'=>1,'lifetime_xp'=>0]);

        // Compteurs utiles
        $totalCorrect = (int) $p->total_correct; // déjà maintenu dans RoundController
        $bestStreak   = (int) $p->best_streak;

        // Exemple: corrects “rapides” < 1000 ms
        $fastCorrects = Submission::where('user_id',$u->id)
            ->where('is_correct', 1)
            ->where('time_ms', '<=', 1000)
            ->count();

        $bars = [
            [
                'code'    => 'FIRST_BLOOD',
                'label'   => '初勝利',
                'icon'    => '🥇',
                'current' => $totalCorrect,
                'target'  => 50,
            ],
            [
                'code'    => 'CORRECT_50',
                'label'   => '正解×50',
                'icon'    => '🏅',
                'current' => $totalCorrect,
                'target'  => 50,
            ],
            [
                'code'    => 'CORRECT_100',
                'label'   => '正解×100',
                'icon'    => '🎖️',
                'current' => $totalCorrect,
                'target'  => 100,
            ],
            [
                'code'    => 'STREAK_5',
                'label'   => '連勝×5（ベスト）',
                'icon'    => '🔥',
                'current' => min($bestStreak, 5),
                'target'  => 5,
            ],
            [
                'code'    => 'SPRINTER',
                'label'   => '瞬速',
                'icon'    => '⚡',
                'current' => $fastCorrects,
                'target'  => 10,
            ],
            [
                'code'    => 'SPRINTER_10',
                'label'   => '瞬速×10（1秒以内の正解）',
                'icon'    => '⚡',
                'current' => $fastCorrects,
                'target'  => 10,
            ],
        ];

        foreach ($bars as &$b) {
            $b['pct'] = (int) round(100 * min(1, $b['current'] / max(1, $b['target'])));
        }

        return response()->json(['bars' => $bars]);
    }
}
