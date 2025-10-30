<?php

namespace App\Http\Controllers;

use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\Round;
use App\Models\Word;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class SoloController extends Controller
{
    public function start(Request $req) {
        $data = $req->validate([
            'rounds_count' => 'required|integer|min:5|max:50',
            'difficulty'   => 'required|in:やさしい,難しい',
        ]);

        $user = $req->user();
        $levels = $this->levelsForDifficultyJa($data['difficulty']); // ['N1','N2'] ou ['N3','N4','N5']

        $match = DB::transaction(function () use ($data, $user, $levels) {
            $m = GameMatch::create([
                'mode'         => 'ソロモード',
                'difficulty'   => $data['difficulty'],
                'rounds_count' => $data['rounds_count'],
                'status'       => '対戦中',
            ]);
            MatchPlayer::create(['game_match_id' => $m->id, 'user_id' => $user->id]);

            // 1) Piocher les mots par groupe JLPT
            $words = $this->pickWordsByLevels($levels, $data['rounds_count']);

            // 2) Générer les rounds
            $i = 1;
            foreach ($words as $w) {
                [$opts, $correctIdx] = $this->buildFourOptionsFromLevels($w, $levels);
                Round::create([
                    'game_match_id' => $m->id,
                    'index'         => $i++,
                    'word_id'       => $w->id,
                    'options'       => $opts,
                    'correct_idx'   => $correctIdx,
                    'starts_at'     => now(),
                ]);
            }

            return $m->load([
                'rounds:id,game_match_id,index,word_id,options,correct_idx,starts_at',
                'rounds.word:id,jp',
            ]);
        });

        return response()->json($match);
    }

    /**
     * やさしい/難しい → groupes de niveaux JLPT
     */
    private function levelsForDifficultyJa(string $difficultyJa): array
    {
        return $difficultyJa === '難しい'
            ? ['N1','N2']
            : ['N3','N4','N5'];
    }

    /**
     * Piocher N mots au hasard dans un groupe de niveaux.
     * Si pas assez de mots, on **complète** avec d’autres niveaux voisins.
     */
    private function pickWordsByLevels(array $levels, int $limit): Collection
    {
        // mots principaux dans le groupe
        $base = Word::whereIn('jlpt_level', $levels)
            ->inRandomOrder()
            ->limit($limit)
            ->get();

        if ($base->count() >= $limit) {
            return $base;
        }

        // fallback: on complète avec des mots hors groupe si besoin
        $missing = $limit - $base->count();
        $fallback = Word::whereNotIn('jlpt_level', $levels)
            ->inRandomOrder()
            ->limit($missing)
            ->get();

        return $base->concat($fallback);
    }

    private function buildFourOptionsFromLevels(Word $w, array $levels): array
    {
        // Réponse correcte : 1 aléatoire parmi les significations du mot
        $ok = Arr::random($w->meanings_en);

        // Cherche plusieurs distracteurs : même groupe de niveaux
        $distractors = Word::whereIn('jlpt_level', $levels)
            ->where('id', '!=', $w->id)
            ->inRandomOrder()
            ->limit(10)
            ->get();

        // Si pas assez de mots dans ce niveau, élargit la recherche
        if ($distractors->count() < 3) {
            $distractors = Word::where('id', '!=', $w->id)
                ->inRandomOrder()
                ->limit(10)
                ->get();
        }

        // Génère un pool de significations "fausses"
        $koPool = collect();
        foreach ($distractors as $d) {
            if (is_array($d->meanings_en)) {
                $koPool = $koPool->merge($d->meanings_en);
            }
        }
        $koPool = $koPool->unique()->values();

        // Tire 3 fausses réponses (ou moins si base trop petite)
        $fakeAnswers = $koPool->count() >= 3
            ? $koPool->random(3)->all()
            : $koPool->take(3)->all();

        // Fusionne correcte + fausses puis mélange
        $opts = array_merge([$ok], $fakeAnswers);
        shuffle($opts);

        // Index de la bonne réponse
        $correctIdx = array_search($ok, $opts, true);

        return [$opts, $correctIdx];
    }
}
