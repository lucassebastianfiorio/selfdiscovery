<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

/**
 * Enneagram Personality Test scoring strategy (Types T1..T9).
 * - Sums Likert responses (1..5) per Enneatype (SHORT: 3 items/type -> 3..15; FULL: 6 items/type -> 6..30).
 * - Computes percentage per type relative to max possible score (items_answered * 5).
 * - Primary type = highest percentage; tie-breaker = most answers with value 5.
 * - Secondary code = dominant adjacent Wing on the 1..9 circle (e.g., for T1 -> T9 vs T2; for T9 -> T8 vs T1).
 */
final class EnneagramStrategy implements ScoringStrategyInterface
{
    public function key(): string
    {
        return 'enneagram';
    }

    public function evaluate(array $answers, array $dimensions, array $config): array
    {
        $maxScale = (float)($config['max_scale'] ?? 5.0);
        $scores = [];
        $counts = [];
        $fives  = [];
        $order  = [];
        $idx    = 0;

        foreach ($dimensions as $dim) {
            $code = (string)$dim['code'];
            $scores[$code] = 0.0;
            $counts[$code] = 0;
            $fives[$code]  = 0;
            $order[$code]  = $idx++;
        }

        foreach ($answers as $ans) {
            $code = (string)($ans['dimension_code'] ?? '');
            if ($code === '' || !array_key_exists($code, $scores)) {
                continue;
            }
            $val = $ans['numeric_value'] !== null ? (float)$ans['numeric_value'] : (float)($ans['weight'] ?? 1.0);
            $scores[$code] += $val;
            $counts[$code]++;
            if ((int)round($val) === 5) {
                $fives[$code]++;
            }
        }

        $percentages = [];
        foreach ($scores as $code => $sum) {
            $maxPossible = max(1.0, $counts[$code] * $maxScale);
            $percentages[$code] = (int)max(0, min(100, round(($sum / $maxPossible) * 100)));
        }

        $codes = array_keys($scores);
        usort($codes, static function (string $a, string $b) use ($percentages, $scores, $fives, $order): int {
            if ($percentages[$b] !== $percentages[$a]) {
                return $percentages[$b] <=> $percentages[$a];
            }
            if ($scores[$b] !== $scores[$a]) {
                return $scores[$b] <=> $scores[$a];
            }
            if ($fives[$b] !== $fives[$a]) {
                return $fives[$b] <=> $fives[$a];
            }
            return ($order[$a] ?? 0) <=> ($order[$b] ?? 0);
        });

        $primaryCode = (string)($codes[0] ?? '');
        $wingCode = $this->resolveDominantWing($primaryCode, $percentages, $scores, $fives);

        return [
            'scores'         => $scores,
            'percentages'    => $percentages,
            'primary_code'   => $primaryCode,
            'secondary_code' => $wingCode ?? (isset($codes[1]) ? (string)$codes[1] : null),
        ];
    }

    private function resolveDominantWing(string $primaryCode, array $percentages, array $scores, array $fives): ?string
    {
        if (!preg_match('/^T([1-9])$/', $primaryCode, $m)) {
            return null;
        }
        $n = (int)$m[1];
        $left  = 'T' . ($n === 1 ? 9 : $n - 1);
        $right = 'T' . ($n === 9 ? 1 : $n + 1);

        if (!isset($scores[$left]) && !isset($scores[$right])) {
            return null;
        }
        if (!isset($scores[$left])) {
            return $right;
        }
        if (!isset($scores[$right])) {
            return $left;
        }

        if ($percentages[$left] !== $percentages[$right]) {
            return $percentages[$left] > $percentages[$right] ? $left : $right;
        }
        if ($scores[$left] !== $scores[$right]) {
            return $scores[$left] > $scores[$right] ? $left : $right;
        }
        if ($fives[$left] !== $fives[$right]) {
            return $fives[$left] >= $fives[$right] ? $left : $right;
        }
        return $right;
    }
}

