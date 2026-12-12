<?php

namespace App\Console\Commands;

use App\Services\EconomyConfigService;
use App\Services\EconomyRuleSetService;
use Illuminate\Console\Command;

class PublishEconomy extends Command
{
    protected $signature = 'economy:publish';

    protected $description = 'Publica a configuração econômica inicial ou uma nova versão quando houver alterações';

    public function handle(
        EconomyConfigService $configService,
        EconomyRuleSetService $ruleSetService
    ): int {
        $config = $configService->validate(
            $configService->initial()
        );

        $active = $ruleSetService->active();

        if ($active && $active->config === $config) {
            $this->info(
                "A configuração econômica versão {$active->version} já está atualizada."
            );

            return Command::SUCCESS;
        }

        if (!$active) {
            $ruleSet = $ruleSetService->ensureInitialActive();

            $this->info(
                "Configuração econômica inicial criada: versão {$ruleSet->version}."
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
