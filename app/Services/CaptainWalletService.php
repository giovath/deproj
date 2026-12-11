<?php

namespace App\Services;

use App\Models\Captain;
use App\Models\CaptainWallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class CaptainWalletService
{
    public function getOrCreate(Captain $captain): CaptainWallet
    {
        return CaptainWallet::firstOrCreate(
            [
                'captain_id' => $captain->id,
            ],
            [
                'coins' => 0,
                'participations' => 0,
                'relics' => 0,
            ]
        );
    }

    public function credit(
        Captain $captain,
        string $type,
        int $amount,
        string $source,
        ?int $referenceId = null,
        ?string $description = null
    ): CaptainWallet {
        return $this->move(
            $captain,
            $type,
            $amount,
            WalletTransaction::OPERATION_CREDIT,
            $source,
            $referenceId,
            $description
        );
    }

    public function debit(
        Captain $captain,
        string $type,
        int $amount,
        string $source,
        ?int $referenceId = null,
        ?string $description = null
    ): CaptainWallet {
        return $this->move(
            $captain,
            $type,
            $amount,
            WalletTransaction::OPERATION_DEBIT,
            $source,
            $referenceId,
            $description
        );
    }

    private function move(
        Captain $captain,
        string $type,
        int $amount,
        string $operation,
        string $source,
        ?int $referenceId,
        ?string $description
    ): CaptainWallet {
        $allowedTypes = [
            WalletTransaction::TYPE_COINS,
            WalletTransaction::TYPE_PARTICIPATIONS,
            WalletTransaction::TYPE_RELICS,
        ];

        if (!in_array($type, $allowedTypes, true)) {
            throw new InvalidArgumentException(
                'Tipo de saldo inválido.'
            );
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException(
                'A quantidade deve ser maior que zero.'
            );
        }

        if (
            !in_array(
                $operation,
                [
                    WalletTransaction::OPERATION_CREDIT,
                    WalletTransaction::OPERATION_DEBIT,
                ],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Operação inválida.'
            );
        }

        if ($source === '' || strlen($source) > 50) {
            throw new InvalidArgumentException(
                'Origem da movimentação inválida.'
            );
        }

        return DB::transaction(function () use (
            $captain,
            $type,
            $amount,
            $operation,
            $source,
            $referenceId,
            $description
        ) {
            $this->getOrCreate($captain);

            $wallet = CaptainWallet::query()
                ->where('captain_id', $captain->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentBalance = (int) $wallet->{$type};

            if (
                $operation === WalletTransaction::OPERATION_DEBIT
                && $currentBalance < $amount
            ) {
                throw new RuntimeException(
                    'Saldo insuficiente para esta operação.'
                );
            }

            $newBalance = $operation === WalletTransaction::OPERATION_CREDIT
                ? $currentBalance + $amount
                : $currentBalance - $amount;

            if ($newBalance > 2147483647) {
                throw new RuntimeException(
                    'O saldo ultrapassa o limite permitido.'
                );
            }

            $wallet->{$type} = $newBalance;
            $wallet->save();

            WalletTransaction::create([
                'captain_id' => $captain->id,
                'type' => $type,
                'operation' => $operation,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'source' => $source,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            return $wallet;
        });
    }
}
