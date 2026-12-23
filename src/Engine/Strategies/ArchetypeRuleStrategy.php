<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

/**
 * Extensible strategy for rule-based / threshold archetype tests (e.g. Attachment Style).
 */
final class ArchetypeRuleStrategy implements ScoringStrategyInterface
{
    public function key(): string
    {
        return 'archetype_rule';
    }

    public function evaluate(array $answers, array $dimensions, array $config): array
    {
        $base = (new DimensionPercentageStrategy())->evaluate($answers, $dimensions, $config);
        $rules = is_array($config['rules'] ?? null) ? $config['rules'] : [];

        foreach ($rules as $rule) {
            $target = (string)($rule['result_code'] ?? '');
            $conditions = is_array($rule['when'] ?? null) ? $rule['when'] : [];
            if ($target === '' || empty($conditions)) {
                continue;
            }
            $matched = true;
            foreach ($conditions as $dimCode => $minPct) {
                if (($base['percentages'][$dimCode] ?? 0) < (int)$minPct) {
                    $matched = false;
                    break;
                }
            }
            if ($matched) {
                $base['primary_code'] = $target;
                break;
            }
        }

        return $base;
    }
}

