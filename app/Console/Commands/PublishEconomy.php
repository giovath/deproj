<?php

namespace App\Console\Commands;

use App\Services\EconomyConfigService;
use App\Services\EconomyRuleSetService;
use Illuminate\Console\Command;

class PublishEconomy extends Command
{
    protected $signature = 'economy:publish';

    protected $description = 'Publica uma nova versão da configuração econômica';

    public function handle(
        EconomyConfigService $configService,
        EconomyRuleSetService $ruleSetService
    ): int {
        $initialConfig = $configService->validate(
            $configService->initial()
        );

        $active = $ruleSetService->active();

        if (!$active) {
            $ruleSet = $ruleSetService->ensureInitialActive();

            $this->info(
                "Configuração econômica inicial criada: versão {$ruleSet->version}."
            );

            return Command::SUCCESS;
        }

        // Preserva a configuração ativa e altera somente a distribuição.
        $config = $active->config;

        $config['rewards']['distribution'] =
            $initialConfig['rewards']['distribution'];

        $config = $configService->validate($config);

        if ($active->config === $config) {
            $this->info(
                "A configuração econômica versão {$active->version} já está atualizada."
            );

            return Command::SUCCESS;
        }

        $newVersion = $ruleSetService->createVersion($config);

        $activated = $ruleSetService->activate($newVersion->id);

        $this->info(
            "Nova configuração econômica publicada: versão {$activated->version}."
        );

        return Command::SUCCESS;
    }
}
