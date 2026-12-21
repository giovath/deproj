<?php

namespace App\Services;

use App\Models\CatalogProduct;
use App\Models\GiftCardCode;
use App\Models\RelicRedemption;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GiftCardInventoryService
{
    /**
     * Cadastra um novo código no estoque de um produto digital.
     */
    public function addCode(
        CatalogProduct $product,
        string $code
    ): GiftCardCode {
        if ($product->delivery_type !== 'digital') {
            throw new RuntimeException(
                'O estoque de códigos só pode ser cadastrado para produtos digitais.'
            );
        }

        $normalizedCode = trim($code);

        if ($normalizedCode === '') {
            throw new RuntimeException(
                'O código do Gift Card não pode estar vazio.'
            );
        }

        $appKey = (string) config('app.key');

        if ($appKey === '') {
            throw new RuntimeException(
                'Não foi possível validar a integridade do código.'
            );
        }

        $codeHash = hash_hmac(
            'sha256',
            $normalizedCode,
            $appKey
        );

        if (GiftCardCode::where('code_hash', $codeHash)->exists()) {
            throw new RuntimeException(
                'Este código já está cadastrado no estoque.'
            );
        }

        return GiftCardCode::create([
            'catalog_product_id' => $product->id,
            'code' => $normalizedCode,
            'code_hash' => $codeHash,
        ]);
    }

    /**
     * Retorna a quantidade de códigos disponíveis para um produto.
     */
    public function availableCount(int $productId): int
    {
        return GiftCardCode::query()
            ->where('catalog_product_id', $productId)
            ->whereNull('relic_redemption_id')
            ->count();
    }

    /**
     * Atribui um código disponível ao resgate.
     */
    public function assignAvailableCode(
        RelicRedemption $redemption
    ): GiftCardCode {
        return DB::transaction(function () use ($redemption) {
            if ($redemption->delivery_type !== 'digital') {
                throw new RuntimeException(
                    'Este resgate não é de um produto digital.'
                );
            }

            if (!$redemption->catalog_product_id) {
                throw new RuntimeException(
                    'O resgate não possui um produto associado.'
                );
            }

            // Evita atribuir outro código caso já exista uma atribuição.
            $existingCode = GiftCardCode::query()
                ->where('relic_redemption_id', $redemption->id)
                ->first();

            if ($existingCode) {
                return $existingCode;
            }

            // Bloqueia o código escolhido durante a atribuição.
            $giftCardCode = GiftCardCode::query()
                ->where('catalog_product_id', $redemption->catalog_product_id)
                ->whereNull('relic_redemption_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$giftCardCode) {
                throw new RuntimeException(
                    'Não há códigos disponíveis para este Gift Card.'
                );
            }

            $giftCardCode->update([
                'relic_redemption_id' => $redemption->id,
                'assigned_at' => now(),
            ]);

            return $giftCardCode->refresh();
        });
    }
}
