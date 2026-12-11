<?php

namespace Database\Seeders;

use App\Services\EconomyRuleSetService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(EconomyRuleSetService $economyRuleSetService): void
    {
        $economyRuleSetService->ensureInitialActive();
    }
}
