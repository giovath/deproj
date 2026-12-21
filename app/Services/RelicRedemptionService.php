<?php

namespace App\Services;

use App\Models\Captain;
use App\Models\CaptainWallet;
use App\Models\CatalogProduct;
use App\Models\RelicRedemption;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RelicRedemptionService
{
    public function __construct(
        private CaptainWalletService $walletService,
        private GiftCardInventoryService $giftCardInventory
    ) {}

    /**
     * Registra uma solicitação de resgate.
     */
    public function create(
        Captain $captain,
        int $productId,
        array $recipientData
    ): RelicRedemption {
        return DB::transaction(function () use (
            $captain,
            $productId,
            $recipientData
        ) {
            $idempotencyKey = $recipientData['idempotency_key'];

            $wallet = $this->walletService->getOrCreate($captain);

            CaptainWallet::query()
                ->whereKey($wallet->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingRedemption = RelicRedemption::query()
                ->where('captain_id', $captain->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingRedemption) {
                return $existingRedemption;
            }

            $product = CatalogProduct::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$product->is_active) {
                throw new RuntimeException(
                    'Este produto não está disponível.'
                );
            }

            if ($product->starts_at && now()->lt($product->starts_at)) {
                throw new RuntimeException(
                    'Este produto ainda não está disponível.'
                );
            }

            if ($product->ends_at && now()->gt($product->ends_at)) {
                throw new RuntimeException(
                    'O período de resgate deste produto terminou.'
                );
            }

            // Produtos digitais utilizam o estoque de códigos.
            // Os demais continuam utilizando catalog_products.stock.
            if ($product->delivery_type === 'digital') {
                if ($this->giftCardInventory->availableCount($product->id) <= 0) {
                    throw new RuntimeException(
                        'Este Gift Card está esgotado.'
                    );
                }
            } elseif ($product->stock !== null && $product->stock <= 0) {
                throw new RuntimeException(
                    'Este produto está esgotado.'
                );
            }

            $relicsSpent = (int) $product->relic_price;

            if ($relicsSpent <= 0) {
                throw new RuntimeException(
                    'O preço de resgate deste produto é inválido.'
                );
            }

            $redemptionData = [
                'captain_id' => $captain->id,
                'catalog_product_id' => $product->id,
                'product_name' => $product->name,
                'relics_spent' => $relicsSpent,
                'status' => RelicRedemption::STATUS_REQUESTED,
                'idempotency_key' => $idempotencyKey,
                'delivery_type' => $product->delivery_type,

                'recipient_name' => $recipientData['recipient_name'],
                'recipient_phone' => $recipientData['recipient_phone'] ?? null,
                'recipient_email' => $recipientData['recipient_email'] ?? null,
                'contact_preference' => $recipientData['contact_preference'],
            ];

            if ($product->delivery_type === 'pix') {
                $redemptionData['pix_key_type'] = $recipientData['pix_key_type'];
                $redemptionData['pix_key'] = $recipientData['pix_key'];
            } elseif ($product->delivery_type === 'physical') {
                $redemptionData = array_merge($redemptionData, [
                    'country_code' => strtoupper($recipientData['country_code']),
                    'postal_code' => $recipientData['postal_code'] ?? null,
                    'region' => $recipientData['region'] ?? null,
                    'city' => $recipientData['city'],
                    'locality' => $recipientData['locality'] ?? null,
                    'address_line1' => $recipientData['address_line1'],
                    'address_line2' => $recipientData['address_line2'] ?? null,
                    'delivery_instructions' => $recipientData['delivery_instructions'] ?? null,
                ]);
            }

            $redemption = RelicRedemption::create($redemptionData);

            $this->walletService->debit(
                $captain,
                'relics',
                $relicsSpent,
                'relic_redemption',
                $redemption->id,
                'Resgate de produto: ' . $product->name
            );

            // O estoque tradicional não é utilizado por produtos digitais.
            if ($product->delivery_type !== 'digital' && $product->stock !== null) {
                $product->decrement('stock');
            }

            return $redemption;
        });
    }

    /**
     * Aprova uma solicitação.
     */
    public function approve(int $redemptionId): RelicRedemption
    {
        return DB::transaction(function () use ($redemptionId) {
            $redemption = RelicRedemption::query()
                ->whereKey($redemptionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($redemption->delivery_type === 'digital') {
                if ($redemption->status === RelicRedemption::STATUS_COMPLETED) {
                    return $redemption;
                }

                if ($redemption->status !== RelicRedemption::STATUS_REQUESTED) {
                    throw new RuntimeException(
                        'Esta solicitação não pode ser aprovada no estado atual.'
                    );
                }

                // A atribuição e a conclusão acontecem na mesma transação.
                $this->giftCardInventory->assignAvailableCode($redemption);

                $redemption->update([
                    'status' => RelicRedemption::STATUS_COMPLETED,
                ]);

                return $redemption->refresh();
            }

            if ($redemption->status === RelicRedemption::STATUS_APPROVED) {
                return $redemption;
            }

            if ($redemption->status !== RelicRedemption::STATUS_REQUESTED) {
                throw new RuntimeException(
                    'Esta solicitação não pode ser aprovada no estado atual.'
                );
            }

            $redemption->update([
                'status' => RelicRedemption::STATUS_APPROVED,
            ]);

            return $redemption->refresh();
        });
    }

    /**
     * Registra o envio e os dados de rastreamento.
     */
    public function ship(
        int $redemptionId,
        string $carrier,
        string $trackingCode,
        ?string $trackingUrl = null
    ): RelicRedemption {
        return DB::transaction(function () use (
            $redemptionId,
            $carrier,
            $trackingCode,
            $trackingUrl
        ) {
            $redemption = RelicRedemption::query()
                ->whereKey($redemptionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($redemption->delivery_type !== 'physical') {
                throw new RuntimeException(
                    'Somente resgates físicos podem ser registrados como envio.'
                );
            }

            if ($redemption->status !== RelicRedemption::STATUS_APPROVED) {
                throw new RuntimeException(
                    'Somente solicitações aprovadas podem ser enviadas.'
                );
            }

            $redemption->update([
                'status' => RelicRedemption::STATUS_SHIPPED,
                'shipping_carrier' => $carrier,
                'tracking_code' => $trackingCode,
                'tracking_url' => $trackingUrl,
            ]);

            return $redemption->refresh();
        });
    }

    /**
     * Conclui uma solicitação física já enviada.
     */
    public function complete(int $redemptionId): RelicRedemption
    {
        return DB::transaction(function () use ($redemptionId) {
            $redemption = RelicRedemption::query()
                ->whereKey($redemptionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($redemption->delivery_type !== 'physical') {
                throw new RuntimeException(
                    'Somente resgates físicos enviados podem ser concluídos por este método.'
                );
            }

            if ($redemption->status === RelicRedemption::STATUS_COMPLETED) {
                return $redemption;
            }

            if ($redemption->status !== RelicRedemption::STATUS_SHIPPED) {
                throw new RuntimeException(
                    'Somente solicitações enviadas podem ser concluídas.'
                );
            }

            $redemption->update([
                'status' => RelicRedemption::STATUS_COMPLETED,
            ]);

            return $redemption->refresh();
        });
    }

    /**
     * Registra o pagamento manual de um resgate PIX e o conclui.
     */
    public function completePix(
        int $redemptionId,
        string $transactionId
    ): RelicRedemption {
        return DB::transaction(function () use (
            $redemptionId,
            $transactionId
        ) {
            $redemption = RelicRedemption::query()
                ->whereKey($redemptionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($redemption->delivery_type !== 'pix') {
                throw new RuntimeException(
                    'Esta solicitação não é um resgate PIX.'
                );
            }

            $transactionId = trim($transactionId);

            if ($transactionId === '') {
                throw new RuntimeException(
                    'Informe a referência da transferência PIX.'
                );
            }

            if ($redemption->status === RelicRedemption::STATUS_COMPLETED) {
                if ($redemption->pix_transaction_id === $transactionId) {
                    return $redemption;
                }

                throw new RuntimeException(
                    'Este resgate PIX já foi concluído com outra referência de pagamento.'
                );
            }

            if ($redemption->status !== RelicRedemption::STATUS_APPROVED) {
                throw new RuntimeException(
                    'Somente resgates PIX aprovados podem receber o registro de pagamento.'
                );
            }

            $redemption->update([
                'status' => RelicRedemption::STATUS_COMPLETED,
                'pix_transaction_id' => $transactionId,
                'pix_paid_at' => now(),
            ]);

            return $redemption->refresh();
        });
    }

    /**
     * Cancela uma solicitação e devolve as relíquias.
     */
    public function cancel(int $redemptionId): RelicRedemption
    {
        return DB::transaction(function () use ($redemptionId) {
            $redemption = RelicRedemption::query()
                ->whereKey($redemptionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($redemption->status === RelicRedemption::STATUS_CANCELLED) {
                return $redemption;
            }

            if (!in_array(
                $redemption->status,
                [
                    RelicRedemption::STATUS_REQUESTED,
                    RelicRedemption::STATUS_APPROVED,
                ],
                true
            )) {
                throw new RuntimeException(
                    'Esta solicitação não pode ser cancelada no estado atual.'
                );
            }

            $captain = $redemption->captain()->firstOrFail();

            // Devolve as relíquias e registra o crédito no histórico.
            $this->walletService->credit(
                $captain,
                'relics',
                (int) $redemption->relics_spent,
                'relic_redemption_refund',
                $redemption->id,
                'Devolução de relíquias: ' . $redemption->product_name
            );

            // Restaura apenas o estoque tradicional.
            // Códigos digitais nunca são liberados automaticamente.
            if (
                $redemption->delivery_type !== 'digital'
                && $redemption->catalog_product_id !== null
            ) {
                $product = CatalogProduct::query()
                    ->whereKey($redemption->catalog_product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product && $product->stock !== null) {
                    $product->increment('stock');
                }
            }

            $redemption->update([
                'status' => RelicRedemption::STATUS_CANCELLED,
            ]);

            return $redemption->refresh();
        });
    }
}
