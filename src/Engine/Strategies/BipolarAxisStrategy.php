<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

/**
 * Bipolar axis scoring strategy (e.g. 4-axis E/I, S/N, T/F, J/P for 16-personalities,
 * or any custom bipolar dimension pairs defined in scoring_config_json['axes']).
 *
 * Supports both Likert scale items (numeric_value 1..5 with optional reverse: true)
 * and forced-choice binary/single_choice items pointing to a left or right pole.
 */
final class BipolarAxisStrategy implements ScoringStrategyInterface
{
    public function key(): string
    {
        return 'bipolar_axis';
    }

    public function evaluate(array $answers, array $dimensions, array $config = []): array
    {
        $axes = $this->resolveAxes($config);
        $defaultMin = isset($config['min_scale']) ? (float)$config['min_scale'] : 1.0;
        $defaultMax = isset($config['max_scale']) ? (float)$config['max_scale'] : 5.0;
        if ($defaultMax <= $defaultMin) {
            $defaultMin = 1.0;
            $defaultMax = 5.0;
        }
        $tiePole = (($config['tie_pole'] ?? 'left') === 'right') ? 'right' : 'left';

        // Map pole code & combined axis code -> [axisIndex, side]
        $poleLookup = [];
        $axisState = [];
        foreach ($axes as $idx => $ax) {
            $left = strtoupper((string)$ax['left']);
            $right = strtoupper((string)$ax['right']);
            $axisCode = $left . $right;
            $axisState[$idx] = [
                'left'       => $left,
                'right'      => $right,
                'axis_code'  => $axisCode,
                'left_raw'   => 0.0,
                'right_raw'  => 0.0,
                'answered'   => 0,
            ];
            $poleLookup[$left] = [$idx, 'left'];
            $poleLookup[$right] = [$idx, 'right'];
            $poleLookup[$axisCode] = [$idx, 'left'];
        }

        foreach ($answers as $ans) {
            $qCfg = [];
            if (!empty($ans['question_config_json'])) {
                $decoded = is_array($ans['question_config_json'])
                    ? $ans['question_config_json']
                    : json_decode((string)$ans['question_config_json'], true);
                if (is_array($decoded)) {
                    $qCfg = $decoded;
                }
            }

            $qMin = isset($qCfg['min']) ? (float)$qCfg['min'] : $defaultMin;
            $qMax = isset($qCfg['max']) ? (float)$qCfg['max'] : $defaultMax;
            if ($qMax <= $qMin) {
                $qMin = $defaultMin;
                $qMax = $defaultMax;
            }
            $isReverse = !empty($qCfg['reverse']) || !empty($ans['reverse']);

            $targets = [];
            if (!empty($ans['weights_json'])) {
                $weights = is_array($ans['weights_json'])
                    ? $ans['weights_json']
                    : json_decode((string)$ans['weights_json'], true);
                if (is_array($weights)) {
                    foreach ($weights as $code => $w) {
                        $c = strtoupper(trim((string)$code));
                        $wf = abs((float)$w);
                        if ($c !== '' && $wf > 0.0 && isset($poleLookup[$c])) {
                            $targets[$c] = ($targets[$c] ?? 0.0) + $wf;
                        }
                    }
                }
            }
            if (empty($targets)) {
                $code = strtoupper(trim((string)($ans['dimension_code'] ?? '')));
                $w = isset($ans['weight']) ? abs((float)$ans['weight']) : 1.0;
                if ($w <= 0.0) {
                    $w = 1.0;
                }
                if ($code !== '' && isset($poleLookup[$code])) {
                    $targets[$code] = $w;
                }
            }

            if (empty($targets)) {
                continue;
            }

            $hasNumeric = isset($ans['numeric_value']) && $ans['numeric_value'] !== null && $ans['numeric_value'] !== '';
            $useWeightAsLikert = !$hasNumeric && !empty($config['likert_from_weight']) && isset($ans['weight']);

            foreach ($targets as $code => $weight) {
                [$idx, $side] = $poleLookup[$code];
                if ($hasNumeric || $useWeightAsLikert) {
                    $val = $hasNumeric ? (float)$ans['numeric_value'] : (float)$ans['weight'];
                    $itemWeight = $hasNumeric ? $weight : 1.0;
                    $val = max($qMin, min($qMax, $val));
                    if ($isReverse) {
                        $val = ($qMax + $qMin) - $val;
                    }
                    $norm = ($val - $qMin) / ($qMax - $qMin); // 0.0 .. 1.0
                    if ($side === 'left') {
                        $axisState[$idx]['left_raw']  += $norm * $itemWeight;
                        $axisState[$idx]['right_raw'] += (1.0 - $norm) * $itemWeight;
                    } else {
                        $axisState[$idx]['right_raw'] += $norm * $itemWeight;
                        $axisState[$idx]['left_raw']  += (1.0 - $norm) * $itemWeight;
                    }
                } else {
                    if ($isReverse) {
                        $side = $side === 'left' ? 'right' : 'left';
                    }
                    if ($side === 'left') {
                        $axisState[$idx]['left_raw'] += $weight;
                    } else {
                        $axisState[$idx]['right_raw'] += $weight;
                    }
                }
                $axisState[$idx]['answered']++;
            }
        }

        $scores = [];
        $percentages = [];
        $axisSummary = [];
        $composite = '';

        foreach ($axisState as $st) {
            $total = $st['left_raw'] + $st['right_raw'];
            if ($total > 0.0) {
                $leftPct = (int)round(($st['left_raw'] / $total) * 100);
                $rightPct = 100 - $leftPct;
                if (abs($st['left_raw'] - $st['right_raw']) < 1e-9) {
                    $winner = $tiePole === 'right' ? $st['right'] : $st['left'];
                } else {
                    $winner = $st['left_raw'] > $st['right_raw'] ? $st['left'] : $st['right'];
                }
            } else {
                $leftPct = 50;
                $rightPct = 50;
                $winner = $tiePole === 'right' ? $st['right'] : $st['left'];
            }

            $composite .= $winner;
            $scores[$st['left']]  = round($st['left_raw'], 2);
            $scores[$st['right']] = round($st['right_raw'], 2);
            $percentages[$st['left']]  = $leftPct;
            $percentages[$st['right']] = $rightPct;

            $axisSummary[$st['axis_code']] = [
                'left'       => $st['left'],
                'right'      => $st['right'],
                'left_pct'   => $leftPct,
                'right_pct'  => $rightPct,
                'winner'     => $winner,
                'answered'   => $st['answered'],
            ];
        }

        // Map declared test_dimensions cleanly (supports 16-type codes, pole codes, or axis codes)
        $dimCodes = [];
        foreach ($dimensions as $d) {
            $c = strtoupper((string)$d['code']);
            $dimCodes[] = $c;
            if (!isset($percentages[$c])) {
                if (isset($axisSummary[$c])) {
                    $ax = $axisSummary[$c];
                    $percentages[$c] = max($ax['left_pct'], $ax['right_pct']);
                    $scores[$c] = round(max($scores[$ax['left']], $scores[$ax['right']]), 2);
                } elseif (strlen($c) === count($axisState)) {
                    // 16-type profile code (e.g. INTJ): affinity = average of matching pole percentages
                    $sumPct = 0;
                    $valid = true;
                    foreach ($axisState as $i => $st) {
                        $ch = $c[$i];
                        if ($ch === $st['left'] || $ch === $st['right']) {
                            $sumPct += $percentages[$ch];
                        } else {
                            $valid = false;
                            break;
                        }
                    }
                    $percentages[$c] = $valid ? (int)round($sumPct / max(1, count($axisState))) : 0;
                    $scores[$c] = (float)$percentages[$c];
                } else {
                    $percentages[$c] = 0;
                    $scores[$c] = 0.0;
                }
            }
        }

        // Determine primary & secondary code among declared dimensions (or poles if none match)
        $primaryCode = '';
        $secondaryCode = null;
        if (in_array($composite, $dimCodes, true)) {
            $primaryCode = $composite;
            $ranked = $dimCodes;
            usort($ranked, static function (string $a, string $b) use ($percentages, $scores): int {
                $cmp = ($percentages[$b] ?? 0) <=> ($percentages[$a] ?? 0);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ($scores[$b] ?? 0.0) <=> ($scores[$a] ?? 0.0);
            });
            foreach ($ranked as $rc) {
                if ($rc !== $primaryCode) {
                    $secondaryCode = $rc;
                    break;
                }
            }
        } else {
            $pool = !empty($dimCodes) ? $dimCodes : array_keys($percentages);
            usort($pool, static function (string $a, string $b) use ($percentages, $scores): int {
                $cmp = ($percentages[$b] ?? 0) <=> ($percentages[$a] ?? 0);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ($scores[$b] ?? 0.0) <=> ($scores[$a] ?? 0.0);
            });
            $primaryCode = (string)($pool[0] ?? $composite);
            $secondaryCode = $pool[1] ?? null;
        }

        return [
            'scores'         => $scores,
            'percentages'    => $percentages,
            'primary_code'   => $primaryCode,
            'secondary_code' => $secondaryCode,
            'composite_code' => $composite,
            'axes'           => $axisSummary,
        ];
    }

    /**
     * @return array<int, array{left:string, right:string}>
     */
    private function resolveAxes(array $config): array
    {
        if (!empty($config['axes']) && is_array($config['axes'])) {
            $valid = [];
            foreach ($config['axes'] as $ax) {
                if (is_array($ax) && !empty($ax['left']) && !empty($ax['right'])) {
                    $valid[] = [
                        'left'  => strtoupper(trim((string)$ax['left'])),
                        'right' => strtoupper(trim((string)$ax['right'])),
                    ];
                }
            }
            if (!empty($valid)) {
                return $valid;
            }
        }

        return [
            ['left' => 'E', 'right' => 'I'],
            ['left' => 'S', 'right' => 'N'],
            ['left' => 'T', 'right' => 'F'],
            ['left' => 'J', 'right' => 'P'],
        ];
    }
}

