<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EconomyRuleSetService;

class InitializeEconomy extends Command
{
    protected $signature = 'economy:initialize';

    protected $description = 'Inicializa a configuração econômica padrão, caso ainda não exista uma ativa';

    public function handle(EconomyRuleSetService $service): int
    {
        $ruleSet = $service->ensureInitialActive();

        $this->info(
            "Configuração econômica ativa: versão {$ruleSet->version}."
        );

        return Command::SUCCESS;
    }
}
