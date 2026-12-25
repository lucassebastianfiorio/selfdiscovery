<?php
declare(strict_types=1);

namespace App\Engine;

use App\Engine\Strategies\ArchetypeRuleStrategy;
use App\Engine\Strategies\BipolarAxisStrategy;
use App\Engine\Strategies\DimensionPercentageStrategy;
use App\Engine\Strategies\EnneagramStrategy;
use App\Engine\Strategies\ScoringStrategyInterface;
use App\Engine\Strategies\WeightedTraitStrategy;

final class ScoringEngine
{
    /** @var array<string, ScoringStrategyInterface> */
    private array $strategies = [];

    public function __construct()
    {
        $this->register(new DimensionPercentageStrategy());
        $this->register(new WeightedTraitStrategy());
        $this->register(new ArchetypeRuleStrategy());
        $this->register(new EnneagramStrategy());
        $this->register(new BipolarAxisStrategy());
    }

    public function register(ScoringStrategyInterface $strategy): void
    {
        $this->strategies[$strategy->key()] = $strategy;
    }

    public function availableAlgorithms(): array
    {
        return array_keys($this->strategies);
    }

    public function evaluate(string $algorithm, array $answers, array $dimensions, array $config = []): array
    {
        $strategy = $this->strategies[$algorithm] ?? $this->strategies['dimension_percentage'];
        return $strategy->evaluate($answers, $dimensions, $config);
    }
}

