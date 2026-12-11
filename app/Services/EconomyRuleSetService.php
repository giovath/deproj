<?php

namespace App\Services;

use App\Models\EconomyRuleSet;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EconomyRuleSetService
{
    private const LOCK_ID = 2026120901;

    public function __construct(
        private readonly EconomyConfigService $configService
    ) {}

    public function active(): ?EconomyRuleSet
    {
        return EconomyRuleSet::query()
            ->where('is_active', true)
            ->first();
    }

    public function ensureInitialActive(): EconomyRuleSet
    {
        return DB::transaction(function () {
            DB::select(
                'SELECT pg_advisory_xact_lock(?)',
                [self::LOCK_ID]
            );

            $active = $this->active();

            if ($active) {
                return $active;
            }

            $config = $this->configService->validate(
                $this->configService->initial()
            );

            $lastVersion = EconomyRuleSet::query()
                ->max('version');

            return EconomyRuleSet::create([
                'version' => ((int) $lastVersion) + 1,
                'config' => $config,
                'is_active' => true,
                'activated_at' => now(),
            ]);
        });
    }

    public function createVersion(array $config): EconomyRuleSet
    {
        $config = $this->configService->validate($config);

        return DB::transaction(function () use ($config) {
            DB::select(
                'SELECT pg_advisory_xact_lock(?)',
                [self::LOCK_ID]
            );

            $lastVersion = EconomyRuleSet::query()
                ->max('version');

            return EconomyRuleSet::create([
                'version' => ((int) $lastVersion) + 1,
                'config' => $config,
                'is_active' => false,
            ]);
        });
    }

    public function activate(int $id): EconomyRuleSet
    {
        return DB::transaction(function () use ($id) {
            DB::select(
                'SELECT pg_advisory_xact_lock(?)',
                [self::LOCK_ID]
            );

            $target = EconomyRuleSet::query()->find($id);

            if (!$target) {
                throw new RuntimeException(
                    'Conjunto de regras economicas nao encontrado.'
                );
            }

            EconomyRuleSet::query()
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                ]);

            $target->update([
                'is_active' => true,
                'activated_at' => now(),
            ]);

            return $target->fresh();
        });
    }
}
