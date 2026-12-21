<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\TikTokAuthController;
use App\Http\Controllers\Auth\TelegramAuthController;
use App\Models\Captain;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\GameController;
use App\Services\Games\GameCatalogService;

use Illuminate\Support\Facades\Log;

use App\Models\User;

use App\Services\CaptainService;
use App\Services\CaptainWalletService;
use App\Services\CaptainStateService;
use App\Services\TreasureProgressService;

use App\Models\DailyTreasureProgress;
use App\Models\CaptainWallet;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\ExpeditionController;

use App\Services\EconomyService;

use App\Http\Controllers\RelicRedemptionController;

use App\Http\Controllers\Admin\RelicRedemptionAdminController;

use App\Http\Controllers\Admin\CatalogProductAdminController;

use App\Http\Controllers\Admin\GiftCardInventoryAdminController;

Route::redirect('/', '/porto')->name('home');

Route::get('/mapa', function (
    CaptainService $captainService,
    TreasureProgressService $progressService
) {
    $captain = $captainService->getOrCreate();

    $progress = $progressService->getOrCreate($captain);

    return view('welcome', [
        'mission1Completed' => $progress->mission1_completed,
        'mission2Completed' => $progress->mission2_completed,
        'treasureAvailable' => $progress->treasure_available,
        'treasureCollected' => $progress->treasure_collected,
    ]);
})->name('mapa');

Route::get('/como-funciona', function () {
    return view('como-funciona');
})->name('como-funciona');

Route::get('/data-deletion', function () {
    return view('data-deletion');
})->name('data-deletion');

Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');

/**
 * OAuth TikTok
 */
Route::get('/auth/tiktok/redirect', [TikTokAuthController::class, 'redirect'])
    ->name('auth.tiktok.redirect');

Route::get('/auth/tiktok/callback', [TikTokAuthController::class, 'callback'])
    ->name('auth.tiktok.callback');



Route::get('/ilha-da-fortuna', function (
    Request $request,
    CaptainService $captainService,
    CaptainWalletService $walletService
) {

    $captain = $captainService->getOrCreate();

    $wallet = $walletService->getOrCreate($captain);

    $ref = $request->query('ref');

    if ($ref && !$captain->referred_by_captain_id) {

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $captain,
            $ref
        ) {

            $currentCaptain = Captain::whereKey($captain->id)
                ->lockForUpdate()
                ->first();

            if (!$currentCaptain || $currentCaptain->referred_by_captain_id) {
                return;
            }

            $referrer = Captain::where('ref_code', $ref)->first();

            if (
                $referrer &&
                $referrer->id !== $currentCaptain->id &&
                $referrer->referred_by_captain_id !== $currentCaptain->id
            ) {
                $currentCaptain->update([
                    'referred_by_captain_id' => $referrer->id,
                ]);
            }
        });
    }

    return view('ilha-da-fortuna', compact('wallet'));
});

Route::post('/auth/telegram', [
    TelegramAuthController::class,
    'authenticate'
])->name('auth.telegram');


Route::get('/navio', function (
    CaptainService $captainService,
    TreasureProgressService $progressService
) {
    $captain = $captainService->getOrCreate();

    $progress = $progressService->getOrCreate($captain);

    if (!$progress->mission1_completed) {
        return redirect('/mapa');
    }

    return view('navio', [
        'captain' => $captain,
        'referralCompleted' => (bool) $captain->referral_completed,
    ]);
})->name('navio');


Route::get('/mission2/status', function (
    CaptainService $captainService
) {
    $captain = $captainService->getOrCreate();

    return response()->json([
        'completed' => (bool) $captain->referral_completed,
    ]);
});



Route::post('/mission1/complete', function (
    CaptainService $captainService,
    TreasureProgressService $progressService
) {

    $captain = $captainService->getOrCreate();

    \Illuminate\Support\Facades\DB::transaction(function () use (
        $captain,
        $progressService
    ) {

        $progressService->completeMission1($captain);

        $currentCaptain = Captain::whereKey($captain->id)
            ->lockForUpdate()
            ->firstOrFail();

        if (!$currentCaptain->referred_by_captain_id) {
            return;
        }

        $referrer = Captain::whereKey(
            $currentCaptain->referred_by_captain_id
        )
            ->lockForUpdate()
            ->first();

        if ($referrer && !$referrer->referral_completed) {
            $referrer->update([
                'referral_completed' => true,
            ]);
        }
    });

    return response()->json([
        'success' => true,
    ]);
});



Route::post('/mission2/complete', function (
    CaptainService $captainService,
    TreasureProgressService $progressService
) {
    $captain = $captainService->getOrCreate();

    try {
        $progressService->completeMission2($captain);
    } catch (\RuntimeException $exception) {
        return response()->json([
            'success' => false,
            'message' => $exception->getMessage(),
        ], 422);
    }

    return response()->json([
        'success' => true,
    ]);
});


Route::get('/tesouro', function (
    CaptainService $captainService,
    TreasureProgressService $progressService
) {
    $captain = $captainService->getOrCreate();
    $progress = $progressService->getOrCreate($captain);

    if (Auth::check()) {
        $nextTreasure = Auth::user()->next_treasure_at;

        if ($nextTreasure && now()->lt($nextTreasure)) {
            return redirect('/porto')
                ->with('message', 'Seu baÃº diÃ¡rio ainda nÃ£o estÃ¡ disponÃ­vel.');
        }
    }

    if (!$progress->treasure_available) {
        return redirect('/porto')
            ->with('message', 'Conclua as missÃµes para liberar seu baÃº.');
    }

    return view('tesouro');
});


Route::post('/tesouro/coletar', function (
    CaptainService $captainService,
    CaptainWalletService $walletService,
    TreasureProgressService $progressService,
    EconomyService $economyService
) {
    $result = DB::transaction(function () use (
        $captainService,
        $walletService,
        $progressService,
        $economyService
    ) {
        /*
         * Bloqueia o usuÃ¡rio autenticado para impedir
         * duas coletas no mesmo intervalo diÃ¡rio.
         */
        $user = null;

        if (Auth::check()) {
            $user = User::query()
                ->whereKey(Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $user->next_treasure_at &&
                now()->lt($user->next_treasure_at)
            ) {
                return [
                    'success' => false,
                    'message' => 'BaÃº diÃ¡rio indisponÃ­vel.'
                ];
            }
        }

        $captain = $captainService->getOrCreate();

        /*
         * Bloqueia o progresso diÃ¡rio para impedir
         * que duas requisiÃ§Ãµes coletem o mesmo baÃº.
         */
        $progress = $progressService->getOrCreate($captain);

        $progress = DailyTreasureProgress::query()
            ->whereKey($progress->id)
            ->lockForUpdate()
            ->firstOrFail();

        if (!$progress->treasure_available) {
            return [
                'success' => false,
                'message' => 'Tesouro ainda nÃ£o liberado.'
            ];
        }

        /*
         * Utiliza os parÃ¢metros da configuraÃ§Ã£o econÃ´mica ativa.
         */
        $ruleSet = $economyService->activeRuleSet();

        $coins = $economyService->drawDailyTreasureCoins(
            $ruleSet
        );

        /*
         * Credita as moedas e registra a movimentaÃ§Ã£o.
         */
        $wallet = $walletService->credit(
            $captain,
            'coins',
            $coins,
            'daily_treasure',
            $progress->id,
            'Recompensa do baÃº diÃ¡rio'
        );

        /*
         * Atualiza o cooldown do usuÃ¡rio autenticado.
         */
        if ($user) {
            $user->next_treasure_at = now()->addDay();
            $user->save();
        }

        /*
         * Marca o baÃº como coletado na mesma transaÃ§Ã£o.
         */
        $progress->update([
            'treasure_available' => false,
            'treasure_collected' => true,
        ]);

        return [
            'success' => true,
            'coins' => $coins,
            'wallet_coins' => $wallet->coins,
        ];
    });

    if ($result['success']) {
        session([
            'coins' => $result['wallet_coins'],
            'treasure_collected' => true,
        ]);

        return response()->json([
            'success' => true,
            'coins' => $result['coins'],
        ]);
    }

    return response()->json([
        'success' => false,
        'message' => $result['message'],
    ]);
});



Route::get('/porto', function (
    CaptainService $captainService,
    CaptainStateService $stateService
) {
    $coins = 0;
    $participations = 0;
    $relics = 0;

    $captain = $captainService->current();

    if (Auth::check()) {
        $captain = $captainService->getOrCreate();
    }

    if ($captain) {
        $wallet = $stateService->wallet($captain);

        $coins = $wallet->coins;
        $participations = $wallet->participations;
        $relics = $wallet->relics;
    }

    $products = $products = \App\Models\CatalogProduct::query()
        ->addSelect([
            'available_codes_count' => \App\Models\GiftCardCode::query()
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'catalog_product_id',
                    'catalog_products.id'
                )
                ->whereNull('relic_redemption_id'),
        ])
        ->where('is_active', true)
        ->where(function ($query) {
            $query->whereNull('starts_at')
                ->orWhere('starts_at', '<=', now());
        })
        ->where(function ($query) {
            $query->whereNull('ends_at')
                ->orWhere('ends_at', '>=', now());
        })
        ->orderBy('sort_order')
        ->orderBy('relic_price')
        ->get();

    $redemptions = $captain
        ? $captain->redemptions()
        ->with('giftCardCode')
        ->latest()
        ->get()
        : collect();

    return view('porto', [
        'coins' => $coins,
        'participations' => $participations,
        'relics' => $relics,
        'products' => $products,
        'redemptions' => $redemptions,
        'treasureState' => $stateService->treasureState(),
    ]);
});

Route::post(
    '/resgates',
    [RelicRedemptionController::class, 'store']
)->name('redemptions.store');


Route::post(
    '/jogos/comprar-participacao',
    function (
        CaptainService $captainService,
        CaptainWalletService $walletService,
        EconomyService $economyService
    ) {
        $captain = $captainService->current();

        if (!$captain) {
            return response()->json([
                'success' => false,
                'message' => 'CapitÃ£o nÃ£o encontrado.'
            ]);
        }

        try {
            $result = DB::transaction(function () use (
                $captain,
                $walletService,
                $economyService
            ) {
                $ruleSet = $economyService->activeRuleSet();

                $cost = $economyService->expeditionCost($ruleSet);

                /*
                 * Debita moedas e registra a movimentaÃ§Ã£o.
                 */
                $walletService->debit(
                    $captain,
                    'coins',
                    $cost,
                    'participation_purchase',
                    null,
                    'Compra de participaÃ§Ã£o para expediÃ§Ã£o'
                );

                /*
                 * Credita uma participaÃ§Ã£o e registra a movimentaÃ§Ã£o.
                 */
                $wallet = $walletService->credit(
                    $captain,
                    'participations',
                    1,
                    'participation_purchase',
                    null,
                    'ParticipaÃ§Ã£o adquirida com moedas'
                );

                return [
                    'success' => true,
                    'coins' => $wallet->coins,
                    'participations' => $wallet->participations,
                ];
            });
        } catch (\RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ]);
        }

        session([
            'coins' => $result['coins'],
            'participations' => $result['participations'],
        ]);

        return response()->json($result);
    }
);



Route::get('/jogos', [GameController::class, 'index']);


Route::post(
    '/expedicao/iniciar/{game}',
    [ExpeditionController::class, 'start']
);


Route::get(
    '/expedicao/jogar',
    [ExpeditionController::class, 'play']
);

Route::post(
    '/expedicao/finalizar',
    [ExpeditionController::class, 'finish']
);

Route::get('/jogo/{game}', [GameController::class, 'play']);

/**
 * AdministraÃ§Ã£o de resgates
 * Acesso exclusivo a contas autorizadas.
 */
Route::middleware('admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get(
            '/',
            [RelicRedemptionAdminController::class, 'index']
        )->name('dashboard');

        Route::get(
            '/resgates',
            [RelicRedemptionAdminController::class, 'index']
        )->name('redemptions.index');

        Route::get(
            '/resgates/{id}',
            [RelicRedemptionAdminController::class, 'show']
        )->name('redemptions.show');

        Route::post(
            '/resgates/{id}/aprovar',
            [RelicRedemptionAdminController::class, 'approve']
        )->name('redemptions.approve');

        Route::post(
            '/resgates/{id}/enviar',
            [RelicRedemptionAdminController::class, 'ship']
        )->name('redemptions.ship');

        Route::post(
            '/resgates/{id}/concluir',
            [RelicRedemptionAdminController::class, 'complete']
        )->name('redemptions.complete');

        Route::post(
            '/resgates/{id}/pix/pagar',
            [RelicRedemptionAdminController::class, 'completePix']
        )->name('redemptions.complete-pix');

        Route::post(
            '/resgates/{id}/cancelar',
            [RelicRedemptionAdminController::class, 'cancel']
        )->name('redemptions.cancel');

        // Gerenciamento de produtos
        Route::get('/produtos', [CatalogProductAdminController::class, 'index'])
            ->name('products.index');

        Route::get('/produtos/criar', [CatalogProductAdminController::class, 'create'])
            ->name('products.create');

        Route::post('/produtos', [CatalogProductAdminController::class, 'store'])
            ->name('products.store');

        Route::get('/produtos/{id}/editar', [CatalogProductAdminController::class, 'edit'])
            ->name('products.edit');

        Route::put('/produtos/{id}', [CatalogProductAdminController::class, 'update'])
            ->name('products.update');

        Route::patch('/produtos/{id}/status', [CatalogProductAdminController::class, 'toggleStatus'])
            ->name('products.toggle-status');

        // Estoque de Gift Cards digitais
        Route::get(
            '/produtos/{id}/gift-cards',
            [GiftCardInventoryAdminController::class, 'show']
        )->name('products.gift-cards');

        Route::post(
            '/produtos/{id}/gift-cards',
            [GiftCardInventoryAdminController::class, 'store']
        )->name('products.gift-cards.store');
    });

Route::middleware('auth')->post(
    '/monetag/start',
    [\App\Http\Controllers\MonetagAdController::class, 'start']
)->name('monetag.start');

Route::get(
    '/monetag/postback',
    [\App\Http\Controllers\MonetagAdController::class, 'postback']
)->name('monetag.postback');

Route::middleware('auth')->get(
    '/monetag/status/{ymid}',
    [\App\Http\Controllers\MonetagAdController::class, 'status']
)->name('monetag.status');

/**
 * Healthcheck
 */
Route::get('/ping', fn() => response('ok', 200));
