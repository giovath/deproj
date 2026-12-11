<?php

namespace App\Services;

use App\Models\EconomyRuleSet;
use RuntimeException;

class EconomyService
{
    public function __construct(
        private readonly EconomyRuleSetService $ruleSetService
    ) {}

    /**
     * Retorna as regras econômicas ativas.
     *
     * As operações econômicas não devem funcionar
     * sem uma configuração ativa.
     */
    public function activeRuleSet(): EconomyRuleSet
    {
        $ruleSet = $this->ruleSetService->active();

        if (!$ruleSet) {
            throw new RuntimeException(
                'Nenhuma configuração econômica está ativa.'
            );
        }

        return $ruleSet;
    }

    /**
     * Sorteia a quantidade de moedas do baú diário.
     */
    public function drawDailyTreasureCoins(
        EconomyRuleSet $ruleSet
    ): int {
        $config = $ruleSet->config;

        $treasure = $config['daily_treasure'] ?? null;

        if (!is_array($treasure)) {
            throw new RuntimeException(
                'Configuração do baú diário inválida.'
            );
        }

        $minimum = $treasure['minimum_coins'] ?? null;
        $maximum = $treasure['maximum_coins'] ?? null;

        if (
            !is_int($minimum) ||
            !is_int($maximum) ||
            $minimum < 0 ||
            $maximum < $minimum
        ) {
            throw new RuntimeException(
                'Faixa de moedas do baú diário inválida.'
            );
        }

        return random_int($minimum, $maximum);
    }

    /**
     * Retorna o custo de uma expedição.
     */
    public function expeditionCost(
        EconomyRuleSet $ruleSet
    ): int {
        $cost = $ruleSet->config['expedition']['cost'] ?? null;

        if (!is_int($cost) || $cost <= 0) {
            throw new RuntimeException(
                'Custo da expedição inválido.'
            );
        }

        return $cost;
    }

    /**
     * Retorna a duração de uma expedição em segundos.
     */
    public function expeditionDuration(
        EconomyRuleSet $ruleSet
    ): int {
        $duration = $ruleSet->config['expedition']['duration_seconds'] ?? null;

        if (!is_int($duration) || $duration <= 0) {
            throw new RuntimeException(
                'Duração da expedição inválida.'
            );
        }

        return $duration;
    }

    /**
     * Sorteia a recompensa de uma expedição.
     *
     * Utiliza a versão das regras vinculada à expedição,
     * e não necessariamente a versão atualmente ativa.
     *
     * @return array{amount: int, roll: int}
     */
    public function drawExpeditionReward(
        EconomyRuleSet $ruleSet
    ): array {
        $distribution = $ruleSet->config['rewards']['distribution'] ?? null;

        if (!is_array($distribution) || count($distribution) === 0) {
            throw new RuntimeException(
                'Distribuição de recompensas inválida.'
            );
        }

        $totalChance = 0;

        foreach ($distribution as $reward) {
            if (!is_array($reward)) {
                throw new RuntimeException(
                    'Uma recompensa possui formato inválido.'
                );
            }

            $amount = $reward['amount'] ?? null;
            $chance = $reward['chance'] ?? null;

            if (
                !is_int($amount) ||
                $amount <= 0 ||
                $amount > 1000 ||
                !is_int($chance) ||
                $chance <= 0 ||
                $chance > 100
            ) {
                throw new RuntimeException(
                    'Uma recompensa possui parâmetros inválidos.'
                );
            }

            $totalChance += $chance;
        }

        if ($totalChance !== 100) {
            throw new RuntimeException(
                'A distribuição de recompensas deve totalizar 100%.'
            );
        }

        $roll = random_int(1, 100);
        $cumulativeChance = 0;

        foreach ($distribution as $reward) {
            $cumulativeChance += $reward['chance'];

            if ($roll <= $cumulativeChance) {
                return [
                    'amount' => $reward['amount'],
                    'roll' => $roll,
                ];
            }
        }

        throw new RuntimeException(
            'Não foi possível determinar a recompensa.'
        );
    }
}
