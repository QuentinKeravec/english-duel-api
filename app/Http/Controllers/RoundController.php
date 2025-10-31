<?php

namespace App\Http\Controllers;

use App\Models\MatchPlayer;
use App\Models\Round;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\Leveling;
use App\Models\Achievement;

class RoundController extends Controller
{
    private function unlockMilestones($user, array $milestones, array $counters, array &$unlocked): void
    {
        foreach ($milestones as $m) {
            $code       = $m['code'];
            $at         = (int) ($m['at'] ?? 0);
            $counterKey = $m['counter'] ?? 'total_correct';
            $current    = (int) ($counters[$counterKey] ?? 0);

            if ($current >= $at) {
                $this->unlock($user, $code, $unlocked, [
                    'title'       => $m['title'] ?? $code,
                    'icon'        => $m['icon']  ?? '🏆',
                    'description' => $m['description'] ?? null,
                ]);
            }
        }
    }

    private function unlock($user, string $code, array &$unlocked, array $defaults = [])
    {
        $a = Achievement::firstOrCreate(
            ['code' => $code],
            [
                'title'       => $defaults['title'] ?? $code,
                'icon'        => $defaults['icon'] ?? '🏆',
                'description' => $defaults['description'] ?? null,
            ]
        );

        if (! $user->achievements()->where('achievement_id', $a->id)->exists()) {
            $user->achievements()->attach($a->id, ['unlocked_at' => now()]);
            $unlocked[] = $a;
        }
    }

    public function answer(Round $round, Request $req)
    {
        // borne max = nombre d'options - 1
        $max = max(0, count($round->options) - 1);

        $data = $req->validate([
            'chosen_idx' => ['required','integer','min:0','max:'.$max],
        ]);

        $idx = (int) $data['chosen_idx'];
        $user = $req->user();

        // sécurité: vérifier que l'utilisateur appartient à la partie
        $mp = MatchPlayer::where('game_match_id',$round->game_match_id)->where('user_id',$user->id)->firstOrFail();

        // temps serveur
        $start = $round->starts_at ?? now()->subSeconds(5);
        $t = now()->diffInMilliseconds($start);

        $correct = ((int)$data['chosen_idx'] === (int)$round->correct_idx);

        // Scoring
        $base   = $correct ? 100 : -50;
        $speed  = $correct ? max(0, (int)ceil((3000 - $t)/30)) : 0; // cap ~100
        $streakBonus = $correct ? 10 * ($mp->streak) : 0;
        $delta = $base + $speed + $streakBonus;

        DB::transaction(function() use ($round,$user,$correct,$delta,$t,$mp,$data){
          Submission::create([
            'round_id'=>$round->id,'user_id'=>$user->id,
            'chosen_idx'=>$data['chosen_idx'],'time_ms'=>$t,
            'is_correct'=>$correct,'score_delta'=>$delta
          ]);
          $mp->increment('score', $delta);
          $mp->update(['streak' => $correct ? $mp->streak + 1 : 0]);
        });

        // maj profile (stats + xp + level up)
        $profile = $user->profile()->firstOrCreate([], ['xp'=>0,'level'=>1,'lifetime_xp'=>0]);
        $profile->increment('lifetime_xp', max(0, intdiv($delta, 10))); // bonus cumulatif (optionnel)
        $profile->increment($correct ? 'total_correct' : 'total_wrong');

        if ($correct) {
            // fastest
            if (is_null($profile->fastest_ms) || $t < $profile->fastest_ms) {
                $profile->fastest_ms = $t;
            }
            // best streak (depuis MatchPlayer)
            $profile->best_streak = max($profile->best_streak, (int)$mp->streak + 1);
        }
        $profile->save();

        // XP “joueur”
        $gainXp = max(0, intdiv($delta, 20)); // ex: +300 → +15 XP
        $profile->increment('xp', $gainXp);

        // recalcul du niveau
        $xpTotal = (int) $profile->xp;
        $lv = Leveling::levelForXp($xpTotal);
        if ($lv > $profile->level) {
            $profile->level = $lv;
            $profile->save();
            // notifier le frontend d’un level-up avec un flag
            $leveledUp = true;
        } else {
            $leveledUp = false;
        }
        $progress = Leveling::progress($profile->xp);

        // === Achievements
        $unlocked = [];

        // Usage :
        $milestones = [
            ['code'=>'FIRST_BLOOD','at'=>1,'title'=>'初勝利','icon'=>'🥇'],
            ['code'=>'CORRECT_50','at'=>50,'title'=>'正解×50','icon'=>'🏅'],
            ['code'=>'CORRECT_100','at'=>100,'title'=>'正解×100','icon'=>'🎖️'],
            ['code'=>'STREAK_5','at'=>5,'title'=>'連勝×5','icon'=>'🔥','counter'=>'best_streak'],
            ['code'=>'SPRINTER','at'=>1,'title'=>'瞬速','icon'=>'⚡','counter'=>'fast_corrects'],
            ['code'=>'SPRINTER_10','at'=>10,'title'=>'瞬速×10','icon'=>'⚡','counter'=>'fast_corrects'],
        ];

        $profile->refresh();

        $this->unlockMilestones($user, $milestones, [
            'total_correct' => (int) $profile->total_correct,
            'best_streak'   => (int) $profile->best_streak,
            'fast_corrects' => (int) Submission::where('user_id',$user->id)
                                       ->where('is_correct',1)
                                       ->where('time_ms','<=',1000)
                                       ->count(),
        ], $unlocked);

        return response()->json([
          'correct'       => $correct,
          'score_delta'   => (int)$delta,
          'time_ms'       => (int)$t,
          'total_score'   => (int)$mp->refresh()->score,
          'correct_idx'   => (int)$round->correct_idx,
          'chosen_idx'    => (int)$data['chosen_idx'],
          'level'         => $profile->level,
          'xp'            => $profile->xp,
          'progress'      => $progress,      // { level, current, to_next, ratio }
          'leveled_up'    => $leveledUp,
          'unlocked'      => collect($unlocked)->map(fn($a)=>[
                              'code'=>$a->code,'title'=>$a->title,'icon'=>$a->icon,
                              'description'=>$a->description,
                            ])->values(),
        ]);
    }
}
