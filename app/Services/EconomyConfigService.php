<?php

namespace App\Services;

use InvalidArgumentException;

class EconomyConfigService
{
    /**
     * Configuração inicial baseada na economia atualmente existente.
     *
     * Valores provisórios, não representam a calibração definitiva.
     */
    public function initial(): array
    {
        return [
            'daily_treasure' => [
                'minimum_coins' => 100,
                'maximum_coins' => 199,
            ],

            'expedition' => [
                'cost' => 100,
                'duration_seconds' => 300,
            ],

            'rewards' => [
                'currency' => 'relics',

                'distribution' => [
                    [
                        'amount' => 1,
                        'chance' => 35,
                    ],
                    [
                        'amount' => 2,
                        'chance' => 45,
                    ],
                    [
                        'amount' => 3,
                        'chance' => 20,
                    ],
                ],
            ],

            'coin_packages' => [
                [
                    'price_brl' => 1.00,
                    'coins' => 100,
                ],
                [
                    'price_brl' => 3.00,
                    'coins' => 400,
                ],
                [
                    'price_brl' => 5.00,
                    'coins' => 700,
                ],
            ],

            'relic_reference' => [
                'relics_per_brl' => null,
            ],
        ];
    }

    /**
     * Valida a estrutura e os valores da configuração econômica.
     *
     * Retorna a configuração validada ou lança uma exceção.
     */
    public function validate(array $config): array
    {
        $this->requireKeys($config, [
            'daily_treasure',
            'expedition',
            'rewards',
            'coin_packages',
            'relic_reference',
        ]);

        $treasure = $config['daily_treasure'];
        $this->requireKeys($treasure, [
            'minimum_coins',
            'maximum_coins',
        ]);

        $minimum = $treasure['minimum_coins'];
        $maximum = $treasure['maximum_coins'];

        if (
            !is_int($minimum) ||
            !is_int($maximum) ||
            $minimum < 0 ||
            $maximum < $minimum
        ) {
            throw new InvalidArgumentException(
                'A faixa de moedas do baú diário é inválida.'
            );
        }

        $expedition = $config['expedition'];
        $this->requireKeys($expedition, [
            'cost',
            'duration_seconds',
        ]);

        if (
            !is_int($expedition['cost']) ||
            $expedition['cost'] <= 0 ||
            !is_int($expedition['duration_seconds']) ||
            $expedition['duration_seconds'] <= 0
        ) {
            throw new InvalidArgumentException(
                'Os parâmetros da expedição são inválidos.'
            );
        }

        $rewards = $config['rewards'];
        $this->requireKeys($rewards, [
            'currency',
            'distribution',
        ]);

        if ($rewards['currency'] !== 'relics') {
            throw new InvalidArgumentException(
                'A moeda das recompensas deve ser relics.'
            );
        }

        $distribution = $rewards['distribution'];

        if (!is_array($distribution) || count($distribution) === 0) {
            throw new InvalidArgumentException(
                'A distribuição de recompensas não pode estar vazia.'
            );
        }

        $totalChance = 0;
        $amounts = [];

        foreach ($distribution as $reward) {
            if (!is_array($reward)) {
                throw new InvalidArgumentException(
                    'Uma recompensa possui formato inválido.'
                );
            }

            $this->requireKeys($reward, [
                'amount',
                'chance',
            ]);

            $amount = $reward['amount'];
            $chance = $reward['chance'];

            if (
                !is_int($amount) ||
                $amount <= 0 ||
                $amount > 1000
            ) {
                throw new InvalidArgumentException(
                    'A quantidade de relíquias deve ser um inteiro positivo.'
                );
            }

            if (!is_int($chance) || $chance <= 0 || $chance > 100) {
                throw new InvalidArgumentException(
                    'A probabilidade de cada recompensa deve estar entre 1 e 100.'
                );
            }

            if (in_array($amount, $amounts, true)) {
                throw new InvalidArgumentException(
                    'Não pode haver quantidades de recompensa duplicadas.'
                );
            }

            $amounts[] = $amount;
            $totalChance += $chance;
        }

        if ($totalChance !== 100) {
            throw new InvalidArgumentException(
                'A soma das probabilidades das recompensas deve ser exatamente 100.'
            );
        }

        $packages = $config['coin_packages'];

        if (!is_array($packages) || count($packages) === 0) {
            throw new InvalidArgumentException(
                'É necessário cadastrar pelo menos um pacote de moedas.'
            );
        }

        foreach ($packages as $package) {
            if (!is_array($package)) {
                throw new InvalidArgumentException(
                    'Um pacote de moedas possui formato inválido.'
                );
            }

            $this->requireKeys($package, [
                'price_brl',
                'coins',
            ]);

            $price = $package['price_brl'];
            $coins = $package['coins'];

            if (
                (!is_int($price) && !is_float($price)) ||
                !is_finite((float) $price) ||
                $price <= 0
            ) {
                throw new InvalidArgumentException(
                    'O preço de um pacote deve ser positivo.'
                );
            }

            if (!is_int($coins) || $coins <= 0) {
                throw new InvalidArgumentException(
                    'A quantidade de moedas de um pacote deve ser positiva.'
                );
            }
        }

        $reference = $config['relic_reference'];
        $this->requireKeys($reference, [
            'relics_per_brl',
        ]);

        $relicsPerBrl = $reference['relics_per_brl'];

        if (
            $relicsPerBrl !== null &&
            (
                (!is_int($relicsPerBrl) && !is_float($relicsPerBrl)) ||
                !is_finite((float) $relicsPerBrl) ||
                $relicsPerBrl <= 0
            )
        ) {
            throw new InvalidArgumentException(
                'A referência de relíquias por real deve ser positiva ou nula.'
            );
        }

        return $config;
    }

    /**
     * Verifica a presença das chaves obrigatórias.
     */
    private function requireKeys(array $data, array $keys): void
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $data)) {
                throw new InvalidArgumentException(
                    "Configuração econômica incompleta: chave {$key} ausente."
                );
            }
        }
    }
}
