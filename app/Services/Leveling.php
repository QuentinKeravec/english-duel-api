<?php

namespace App\Services;

class Leveling {
    public static function xpNeededForLevel(int $level): int {
        if ($level <= 1) return 0;
        $l = $level - 1;
        return 50 + 50*$l + 25*$l*$l; // xp pour passer de (level) à (level+1)
    }

    public static function levelForXp(int $xpTotal): int {
        // calcule le niveau entier à partir de l'xp cumulée
        $level = 1;
        $xpLeft = $xpTotal;
        while (true) {
            $need = self::xpNeededForLevel($level);
            if ($need === 0) { $level++; continue; } // skip L1
            if ($xpLeft >= $need) { $xpLeft -= $need; $level++; }
            else break;
        }
        return max(1, $level);
    }

    public static function progress(int $xpTotal): array {
        $level = self::levelForXp($xpTotal);
        // xp déjà dépensée pour atteindre ce niveau
        $spent = 0; $cur = 1;
        while ($cur < $level) { $spent += self::xpNeededForLevel($cur); $cur++; }
        $toNext = self::xpNeededForLevel($level);
        return [
            'level' => $level,
            'current' => $xpTotal - $spent,
            'to_next' => $toNext,
            'ratio' => $toNext > 0 ? ($xpTotal - $spent)/$toNext : 1,
        ];
    }
}
