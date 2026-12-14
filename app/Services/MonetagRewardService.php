<?php

namespace App\Services;

use App\Models\MonetagAdEvent;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class MonetagRewardService
{
    private const ZONE_ID = 9543211;
    private const REWARD_AMOUNT = 100;

    public function __construct(
        private CaptainWalletService $walletService
    ) {}

    public function processPostback(array $payload): bool
    {
        $ymid = trim((string) ($payload['ymid'] ?? ''));

        $eventType = strtolower(trim(
            (string) ($payload['event_type'] ?? '')
        ));

        if (
            $ymid === ''
            || !in_array($eventType, ['impression', 'click'], true)
        ) {
            return false;
        }

        return DB::transaction(function () use ($payload, $ymid, $eventType) {
            $event = MonetagAdEvent::query()
                ->where('ymid', $ymid)
                ->lockForUpdate()
                ->first();

            if (!$event) {
                return false;
            }

            if ($event->credited_at !== null) {
                return false;
            }

            if (
                (int) $event->zone_id !== self::ZONE_ID
                || !isset($payload['zone_id'])
                || !is_numeric($payload['zone_id'])
                || (int) $payload['zone_id'] !== self::ZONE_ID
            ) {
                return false;
            }

            if (
                $event->expires_at !== null
                && now()->greaterThan($event->expires_at)
            ) {
                $event->status = 'expired';
                $event->save();

                return false;
            }

            $rewardEventType = strtolower(trim(
                (string) ($payload['reward_event_type'] ?? '')
            ));

            $event->event_type = $eventType;

            if ($rewardEventType !== '') {
                $event->reward_event_type = substr(
                    $rewardEventType,
                    0,
                    30
                );
            }

            if (
                isset($payload['sub_zone_id'])
                && is_numeric($payload['sub_zone_id'])
            ) {
                $event->sub_zone_id = (int) $payload['sub_zone_id'];
            }

            if (
                isset($payload['estimated_price'])
                && is_numeric($payload['estimated_price'])
            ) {
                $event->estimated_price = $payload['estimated_price'];
            }

            if ($rewardEventType === 'non_valued') {
                $event->status = 'non_valued';
                $event->save();

                return false;
            }

            if ($rewardEventType !== 'valued') {
                $event->save();

                return false;
            }

            $captain = $event->captain()->firstOrFail();

            $this->walletService->credit(
                $captain,
                WalletTransaction::TYPE_COINS,
                self::REWARD_AMOUNT,
                'monetag_rewarded_ad',
                $event->id,
                'Recompensa por anúncio assistido'
            );

            $event->status = 'rewarded';
            $event->reward_amount = self::REWARD_AMOUNT;
            $event->credited_at = now();
            $event->save();

            return true;
        });
    }
}
