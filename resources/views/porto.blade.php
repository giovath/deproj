<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script src="//libtl.com/sdk.js" data-zone="9543211" data-sdk="show_9543211"></script>

    @include('partials.analytics')

    @vite('resources/css/app.css')
    <title>Porto do Tesouro</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --sea-deep: #071e2b;
            --sea-blue: #0b3447;
            --wood-light: #80532f;
            --wood-mid: #59391f;
            --wood-dark: #342116;
            --gold: #f0c36a;
            --gold-soft: #d6a84d;
            --text-main: #f5deb3;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 32px 20px;

            background-color: var(--sea-deep);

            background-image:
                radial-gradient(ellipse at 15% 20%, rgba(31, 112, 139, .35), transparent 40%),
                radial-gradient(ellipse at 85% 70%, rgba(15, 91, 119, .3), transparent 45%),
                radial-gradient(ellipse at 50% 0%, rgba(41, 112, 133, .2), transparent 50%),
                repeating-linear-gradient(115deg,
                    transparent 0,
                    transparent 65px,
                    rgba(130, 204, 215, .025) 66px,
                    transparent 68px),
                linear-gradient(180deg, #092b3c 0%, #061b29 100%);

            background-attachment: fixed;
            font-family: Arial, sans-serif;
            color: var(--text-main);
        }

        .container {
            position: relative;
            isolation: isolate;
            width: 100%;
            max-width: 1040px;
            padding: 34px;
            color: var(--text-main);

            background:
                repeating-linear-gradient(90deg,
                    rgba(255, 255, 255, .018) 0,
                    rgba(255, 255, 255, .018) 2px,
                    transparent 2px,
                    transparent 90px),
                repeating-linear-gradient(0deg,
                    transparent 0,
                    transparent 88px,
                    rgba(0, 0, 0, .12) 89px,
                    transparent 91px),
                linear-gradient(135deg,
                    #76502f 0%,
                    #59391f 35%,
                    #684528 65%,
                    #49301d 100%);

            border: 3px solid #382519;
            border-radius: 18px;

            box-shadow:
                0 0 0 3px rgba(180, 133, 66, .35),
                0 18px 55px rgba(0, 0, 0, .55),
                inset 0 0 35px rgba(0, 0, 0, .28);
        }

        /* BORDAS E ESTRUTURA DO CAIS */

        .container::before {
            content: "";
            position: absolute;
            inset: 9px;
            border: 1px solid rgba(235, 191, 111, .23);
            border-radius: 11px;
            pointer-events: none;
            z-index: -1;
        }

        .container::after {
            content: "";
            position: absolute;
            top: 0;
            left: 18px;
            right: 18px;
            height: 7px;
            border-radius: 0 0 5px 5px;
            background: linear-gradient(90deg,
                    #382519,
                    #a87943,
                    #49301d);
            opacity: .8;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 14px;
        }

        h1 {
            color: var(--gold);
            font-size: 1.8rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, .45);
            letter-spacing: .5px;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 12px;
            background: rgba(25, 15, 8, .45);
            border: 1px solid rgba(212, 170, 74, .2);
            border-radius: 999px;
        }

        .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--gold-soft);
        }

        .profile-name {
            font-size: .9rem;
            color: var(--text-main);
            max-width: 140px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .login-button {
            border: 1px solid rgba(212, 170, 74, .5);
            cursor: pointer;
            padding: 11px 20px;
            border-radius: 999px;
            background: rgba(30, 19, 10, .55);
            color: var(--gold);
            font-family: Arial, sans-serif;
            font-weight: bold;
            font-size: .9rem;
            transition: .25s ease;
        }

        .login-button:hover {
            background: rgba(212, 170, 74, .22);
            transform: translateY(-2px);
        }

        /* NAVEGAÇÃO */

        .map-return {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 20px;
            padding: 9px 15px;
            border-radius: 999px;
            background: rgba(25, 16, 9, .5);
            border: 1px solid rgba(212, 170, 74, .35);
            color: var(--gold);
            font-size: .85rem;
            font-weight: bold;
            text-decoration: none;
            transition: .25s ease;
        }

        .map-return:hover {
            background: rgba(212, 170, 74, .2);
            transform: translateY(-2px);
        }

        /* CARTEIRA */

        .wallet-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .wallet {
            position: relative;
            overflow: hidden;
            min-width: 0;
            padding: 22px;
            margin-bottom: 0;

            background:
                linear-gradient(145deg, rgba(255, 255, 255, .07), transparent 55%),
                linear-gradient(135deg, #392519, #24170f);

            border: 1px solid rgba(224, 177, 94, .35);
            border-radius: 13px;

            box-shadow:
                inset 0 1px rgba(255, 255, 255, .05),
                0 5px 12px rgba(0, 0, 0, .2);
        }

        .wallet::after {
            content: "";
            position: absolute;
            width: 90px;
            height: 90px;
            right: -30px;
            top: -30px;
            border: 1px solid rgba(240, 195, 106, .12);
            border-radius: 50%;
            box-shadow:
                0 0 0 12px rgba(240, 195, 106, .025),
                0 0 0 24px rgba(240, 195, 106, .02);
            pointer-events: none;
        }

        .wallet-title {
            font-size: .95rem;
            opacity: .9;
        }

        .wallet-value {
            font-size: 2.1rem;
            font-weight: bold;
            color: var(--gold);
            margin: 8px 0;
            text-shadow: 0 2px 5px rgba(0, 0, 0, .35);
            overflow-wrap: anywhere;
        }

        /* PAINÉIS */

        .section {
            position: relative;
            background:
                linear-gradient(145deg, rgba(255, 255, 255, .045), transparent 55%),
                rgba(37, 24, 15, .88);

            border: 1px solid rgba(212, 170, 74, .27);
            border-radius: 13px;
            padding: 22px;
            margin-bottom: 20px;

            box-shadow:
                inset 0 1px rgba(255, 255, 255, .035),
                0 5px 14px rgba(0, 0, 0, .17);
        }

        .section h2 {
            color: var(--gold);
            margin-bottom: 12px;
            font-size: 1.15rem;
            text-shadow: 0 1px 3px rgba(0, 0, 0, .3);
        }

        .section p {
            line-height: 1.55;
        }

        .small {
            margin-top: 10px;
            opacity: .78;
            font-size: .9rem;
            line-height: 1.5;
        }

        /* BAÚ DIÁRIO */

        .treasure-section {
            border-color: rgba(240, 195, 106, .5);
            background:
                radial-gradient(ellipse at 90% 10%, rgba(214, 168, 77, .16), transparent 45%),
                linear-gradient(135deg, #49301d, #26190f);
            box-shadow:
                inset 0 0 25px rgba(214, 168, 77, .06),
                0 7px 20px rgba(0, 0, 0, .22);
        }

        .treasure-section h2 {
            font-size: 1.25rem;
        }

        .treasure-section .wallet-value {
            margin-top: 12px;
        }

        /* BOTÕES */

        button,
        .explore-button {
            border: none;
            border-radius: 10px;
            padding: 15px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            color: #28190d;

            background: linear-gradient(180deg,
                    #f0c36a,
                    #c58c35);

            box-shadow:
                inset 0 1px rgba(255, 255, 255, .3),
                0 3px 8px rgba(0, 0, 0, .2);

            transition: .2s;
        }

        button:hover,
        .explore-button:hover {
            transform: translateY(-2px);
            filter: brightness(1.08);
        }

        button:disabled {
            opacity: .45;
            cursor: not-allowed;
            transform: none;
        }

        .explore-button {
            display: block;
            width: 100%;
            margin-top: 14px;
            text-align: center;
            text-decoration: none;
        }

        /* MENSAGENS */

        .alert {
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 18px;
            line-height: 1.5;
            font-size: .92rem;
        }

        .alert-success {
            background: rgba(50, 150, 80, .15);
            border: 1px solid rgba(80, 190, 110, .4);
            color: #a9e6b5;
        }

        .alert-error {
            background: rgba(190, 60, 45, .15);
            border: 1px solid rgba(220, 90, 70, .4);
            color: #ffb5a8;
        }

        /* CATÁLOGO */

        .catalog-intro {
            opacity: .82;
            font-size: .92rem;
            margin-bottom: 18px;
            line-height: 1.55;
        }

        .product-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .product-card {
            background:
                linear-gradient(145deg, rgba(255, 255, 255, .055), transparent 55%),
                #281a10;

            border: 1px solid rgba(212, 170, 74, .25);
            border-radius: 12px;
            overflow: hidden;

            display: flex;
            flex-direction: column;
            min-width: 0;

            box-shadow: 0 4px 12px rgba(0, 0, 0, .2);
            transition: transform .2s ease, border-color .2s ease;
        }

        .product-card:hover {
            transform: translateY(-3px);
            border-color: rgba(240, 195, 106, .55);
        }

        .product-image {
            width: 100%;
            height: 175px;
            object-fit: cover;
            background: rgba(0, 0, 0, .25);
            border-bottom: 1px solid rgba(212, 170, 74, .2);
        }

        .product-placeholder {
            height: 175px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 2.8rem;
            background: linear-gradient(135deg, #392519, #1e140d);
            border-bottom: 1px solid rgba(212, 170, 74, .2);
        }

        .product-content {
            padding: 14px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-name {
            color: var(--gold);
            font-weight: bold;
            font-size: .98rem;
            line-height: 1.4;
            margin-bottom: 8px;
        }

        .product-description {
            font-size: .83rem;
            line-height: 1.45;
            opacity: .76;
            margin-bottom: 13px;
            white-space: pre-line;
        }

        .product-price {
            font-size: 1.05rem;
            font-weight: bold;
            color: var(--gold);
            margin-top: auto;
        }

        .product-stock {
            font-size: .78rem;
            opacity: .72;
            margin-top: 6px;
            line-height: 1.4;
        }

        .product-card button {
            width: 100%;
            border-radius: 0;
            margin-top: 12px;
            padding: 13px 8px;
            font-size: .85rem;
        }

        .product-card button:disabled {
            opacity: .45;
            cursor: not-allowed;
            transform: none;
        }

        .product-card .external-product-link {
            display: block;
            width: 100%;
            margin-top: 12px;
            padding: 11px 8px;
            border: 1px solid rgba(212, 170, 74, .45);
            border-radius: 8px;
            background: rgba(212, 170, 74, .10);
            color: var(--gold);
            text-align: center;
            text-decoration: none;
            font-size: .85rem;
            font-weight: bold;
            transition: background .2s ease;
        }

        .product-card .external-product-link:hover {
            background: rgba(212, 170, 74, .22);
        }

        .empty-catalog {
            text-align: center;
            padding: 25px 10px;
            opacity: .75;
            line-height: 1.6;
        }

        /* HISTÓRICO */

        .redemption-item {
            background: rgba(255, 255, 255, .035);
            border: 1px solid rgba(212, 170, 74, .17);
            padding: 15px;
            border-radius: 10px;
            margin-top: 12px;
        }

        .redemption-title {
            color: var(--gold);
            font-weight: bold;
            margin-bottom: 8px;
        }

        .redemption-meta {
            font-size: .84rem;
            line-height: 1.65;
            opacity: .82;
        }

        .status {
            display: inline-block;
            margin-top: 9px;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(212, 170, 74, .15);
            color: var(--gold);
            font-size: .78rem;
            font-weight: bold;
        }

        .redemption-history {
            margin-top: 12px;
        }

        .redemption-history summary {
            cursor: pointer;
            color: var(--gold);
            font-size: 14px;
            padding: 10px 0;
            user-select: none;
        }

        .redemption-history[open] summary {
            margin-bottom: 10px;
        }

        /* MODAIS */

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .84);
            z-index: 100;
            justify-content: center;
            align-items: center;
            padding: 16px;
            overflow-y: auto;
        }

        .modal-box {
            width: 100%;
            max-width: 390px;
            max-height: 90vh;
            overflow-y: auto;
            background: #21150d;
            border: 2px solid rgba(212, 170, 74, .45);
            border-radius: 16px;
            padding: 24px;
            color: var(--text-main);
            box-shadow: 0 15px 45px rgba(0, 0, 0, .5);
        }

        .modal-box h2 {
            color: var(--gold);
            margin-bottom: 12px;
        }

        .modal-box p {
            font-size: .92rem;
            line-height: 1.5;
            margin-bottom: 15px;
        }

        .modal-center {
            text-align: center;
            max-width: 350px;
        }

        .tiktok-login {
            display: block;
            width: 100%;
            padding: 15px;
            border-radius: 10px;
            background: #000;
            color: white;
            text-decoration: none;
            font-weight: bold;
            text-align: center;
        }

        .create-account-link {
            display: inline-block;
            margin-top: 10px;
            color: var(--gold);
            text-decoration: none;
            font-size: .92rem;
        }

        .close-modal {
            margin-top: 15px;
            text-align: center;
            cursor: pointer;
            opacity: .7;
            padding: 8px;
        }

        /* FORMULÁRIO */

        .form-group {
            margin-bottom: 13px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: .86rem;
            color: var(--gold);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid rgba(212, 170, 74, .3);
            background: rgba(255, 255, 255, .07);
            color: var(--text-main);
            font-family: Arial, sans-serif;
            font-size: .92rem;
        }

        .form-group select option {
            background: #21150d;
            color: var(--text-main);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 70px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .form-submit {
            width: 100%;
            margin-top: 8px;
        }

        .form-cancel {
            width: 100%;
            margin-top: 8px;
            background: rgba(255, 255, 255, .1);
            color: var(--text-main);
            box-shadow: none;
        }

        .form-note {
            font-size: .8rem;
            opacity: .7;
            line-height: 1.5;
            margin: 12px 0;
        }

        /* ACESSIBILIDADE E RESPONSIVIDADE */

        button:focus-visible,
        a:focus-visible,
        summary:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 2px solid #f0c36a;
            outline-offset: 3px;
        }

        @media (max-width: 800px) {
            body {
                padding: 20px 14px;
            }

            .container {
                max-width: 680px;
                padding: 26px;
            }

            .product-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 520px) {
            body {
                padding: 12px 9px;
            }

            .container {
                padding: 22px 15px;
                border-radius: 14px;
            }

            .topbar {
                margin-bottom: 22px;
            }

            h1 {
                font-size: 1.45rem;
            }

            .wallet-grid {
                gap: 10px;
            }

            .wallet {
                padding: 15px 12px;
            }

            .wallet-title {
                font-size: .82rem;
                line-height: 1.4;
            }

            .wallet-value {
                font-size: 1.55rem;
            }

            .wallet>div:last-child {
                font-size: .78rem;
                line-height: 1.35;
            }

            .section {
                padding: 17px;
                margin-bottom: 15px;
            }

            .section h2 {
                font-size: 1.05rem;
            }

            .product-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .product-image,
            .product-placeholder {
                height: 135px;
            }

            .product-content {
                padding: 10px;
            }

            .product-name {
                font-size: .9rem;
            }

            .product-description {
                font-size: .78rem;
            }

            .product-price {
                font-size: .92rem;
            }

            .product-stock {
                font-size: .72rem;
            }

            .product-card button,
            .product-card .external-product-link {
                font-size: .76rem;
                padding: 11px 5px;
            }
        }

        @media (max-width: 360px) {
            .wallet-grid {
                grid-template-columns: 1fr;
            }

            .product-list {
                grid-template-columns: 1fr;
            }

            .product-image,
            .product-placeholder {
                height: 180px;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
            }
        }
    </style>
</head>

<body class="porto-page">

    <div class="container">

        <a href="/mapa" class="map-return">
            🗺️ {{ __('messages.voltar_mapa') }}
        </a>

        <div class="topbar">

            <h1>⚓ {{ __('messages.porto') }}</h1>

            @guest
                <button type="button" class="login-button" onclick="openLoginModal()">
                    {{ __('messages.entrar') }}
                </button>
            @else
                <div class="profile">
                    <img class="avatar" src="{{ Auth::user()->avatar ?: asset('images/avatar.png') }}" alt="Avatar">

                    <div class="profile-name">
                        {{ Auth::user()->name }}
                    </div>
                </div>
            @endguest

        </div>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Não foi possível enviar sua solicitação:</strong>

                <ul style="margin: 8px 0 0 20px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- CARTEIRA -->

        <div class="wallet-grid">

            <div class="wallet">

                <div class="wallet-title">
                    💰 {{ __('messages.ouro_capitao') }}
                </div>

                <div class="wallet-value">
                    {{ $coins }}
                </div>

                <div>
                    {{ __('messages.moedas_disponiveis') }}
                </div>

            </div>

            <div class="wallet">

                <div class="wallet-title">
                    🪙 {{ __('messages.reliquias') }}
                </div>

                <div class="wallet-value">
                    {{ $relics }}
                </div>

                <div>
                    {{ __('messages.reliquias_conquistadas') }}
                </div>

            </div>

        </div>

        <!-- BAÚ DIÁRIO -->

        @auth

            @if ($treasureState['available'])
                <div class="section treasure-section">

                    <h2>🎁 {{ __('messages.bau_diario') }}</h2>

                    <p>
                        {{ __('messages.daily_chest_available') }}
                    </p>

                    <a href="/mapa" class="explore-button">
                        🗺️ {{ __('messages.buscar_tesouro') }}
                    </a>

                </div>
            @else
                <div class="section treasure-section">

                    <h2>🎁 {{ __('messages.bau_diario') }}</h2>

                    <p>
                        {{ __('messages.next_chest_available') }}
                    </p>

                    <div class="wallet-value" style="font-size:1.4rem">
                        {{ $treasureState['remaining'] }}
                    </div>

                </div>
            @endif

        @endauth

        @guest

            <div class="section treasure-section">

                <h2>🎁 {{ __('messages.bau_tesouro') }}</h2>

                <p>
                    {{ __('messages.explore_map') }}
                </p>

                <div class="small">
                    {{ __('messages.login_unlock') }}
                </div>

            </div>

        @endguest

        <!-- CATÁLOGO -->

        <div class="section">

            <h2>🏆 Catálogo de Recompensas</h2>

            <p class="catalog-intro">
                Troque suas relíquias por recompensas físicas.
                Confira os produtos disponíveis e escolha sua próxima conquista.
            </p>

            @if ($products->isEmpty())

                <div class="empty-catalog">
                    Nenhuma recompensa disponível no momento.
                    Volte em breve para conferir as novidades!
                </div>
            @else
                <div class="product-list">

                    @foreach ($products as $product)
                        <div class="product-card">

                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="product-image"
                                    loading="lazy">
                            @else
                                <div class="product-placeholder">
                                    🎁
                                </div>
                            @endif

                            <div class="product-content">

                                <div class="product-name">
                                    {{ $product->name }}
                                </div>

                                @if ($product->description)
                                    <div class="product-description">
                                        {{ $product->description }}
                                    </div>
                                @endif

                                <div class="product-price">
                                    🪙 {{ number_format($product->relic_price, 0, ',', '.') }}
                                    relíquias
                                </div>

                                <div class="product-stock">

                                    @if ($product->delivery_type === 'digital')
                                        @if ($product->available_codes_count > 0)
                                            {{ $product->available_codes_count }}
                                            {{ $product->available_codes_count === 1 ? 'Gift Card disponível' : 'Gift Cards disponíveis' }}
                                        @else
                                            Gift Cards esgotados.
                                        @endif
                                    @elseif ($product->stock === null)
                                        Disponibilidade limitada ao período do catálogo.
                                    @elseif ($product->stock > 0)
                                        {{ $product->stock }}
                                        {{ $product->stock === 1 ? 'unidade disponível' : 'unidades disponíveis' }}
                                    @else
                                        Produto esgotado.
                                    @endif

                                </div>

                            </div>

                            @if ($product->external_product_url)
                                <a href="{{ $product->external_product_url }}" target="_blank"
                                    rel="noopener noreferrer" class="external-product-link">
                                    🛍️ Ver produto na loja
                                </a>
                            @endif

                            @if (
                                ($product->delivery_type === 'digital' && $product->available_codes_count <= 0) ||
                                    ($product->delivery_type !== 'digital' && $product->stock !== null && $product->stock <= 0))
                                <button type="button" disabled>
                                    Esgotado
                                </button>
                            @elseif (Auth::check())
                                <button type="button"
                                    onclick="openRedemptionModal(
                                            {{ $product->id }},
                                            @js($product->name),
                                            {{ $product->relic_price }},
                                            @js($product->delivery_type)
                                        )">
                                    Resgatar produto
                                </button>
                            @else
                                <button type="button" onclick="openLoginModal()">
                                    Entrar para resgatar
                                </button>
                            @endif

                        </div>
                    @endforeach

                </div>

            @endif

        </div>

        <!-- EXPEDIÇÕES -->

        <div class="section">

            <h2>
                ⚓ {{ __('messages.expedicoes_premiadas') }}
            </h2>

            <p>
                {{ __('messages.possui_participacoes', [
                    'count' => $participations,
                ]) }}
            </p>

            <div class="small">
                {{ __('messages.use_participacoes') }}
            </div>

        </div>

        <!-- MONETAG REWARDED ADS -->

        @auth
            @if (auth()->user()->provider('telegram'))
                <div class="section">

                    <h2>📺 Ganhe moedas assistindo a anúncios</h2>

                    <p>
                        Assista a um anúncio e receba 100 moedas na sua carteira.
                    </p>

                    <button type="button" id="monetag-watch-button" class="explore-button">
                        ▶️ Assistir anúncio
                    </button>

                    <div id="monetag-status" class="small" role="status" aria-live="polite" style="margin-top:12px"></div>

                </div>
            @endif
        @endauth

        <!-- HISTÓRICO -->

        @auth

            <div class="section">

                <h2>📦 Meus Resgates</h2>

                @forelse ($redemptions as $index => $redemption)
                    @if ($loop->iteration === 2)
                        <details class="redemption-history">
                            <summary>
                                Ver histórico ({{ $redemptions->count() - 1 }} anterior(es))
                            </summary>
                    @endif

                    <div class="redemption-item">

                        <div class="redemption-title">
                            {{ $redemption->product_name }}
                        </div>

                        <div class="redemption-meta">

                            Relíquias utilizadas:
                            {{ number_format($redemption->relics_spent, 0, ',', '.') }}

                            <br>

                            Solicitação:
                            {{ $redemption->created_at->format('d/m/Y H:i') }}

                            <br>

                            Destinatário:
                            {{ $redemption->recipient_name }}

                        </div>

                        @if ($redemption->delivery_type === 'digital')
                            <div
                                style="margin-top:12px; padding:14px; background:rgba(240,195,106,0.08); border:1px solid rgba(240,195,106,0.25); border-radius:8px;">

                                <strong style="color:#f0c36a;">
                                    Gift Card digital
                                </strong>

                                @if ($redemption->giftCardCode)
                                    <p style="margin:10px 0 6px;">
                                        Seu código está disponível:
                                    </p>

                                    <code
                                        style="display:block; padding:12px; background:rgba(0,0,0,0.25); border-radius:8px; word-break:break-all; color:#fff;">
                                        {{ $redemption->giftCardCode->code }}
                                    </code>

                                    <p class="redemption-meta" style="margin-top:8px;">
                                        Guarde este código e siga as instruções de utilização do Gift Card.
                                    </p>
                                @else
                                    <p class="redemption-meta" style="margin-top:8px;">
                                        Seu Gift Card está aguardando aprovação e atribuição do código.
                                    </p>
                                @endif

                            </div>
                        @endif

                        <div class="status">

                            @switch($redemption->status)
                                @case('requested')
                                    Solicitação recebida
                                @break

                                @case('approved')
                                    Aprovado
                                @break

                                @case('shipped')
                                    Enviado
                                @break

                                @case('completed')
                                    Concluído
                                @break

                                @case('cancelled')
                                    Cancelado
                                @break

                                @default
                                    {{ $redemption->status }}
                            @endswitch

                        </div>

                        @if ($redemption->tracking_code)
                            <div class="redemption-meta" style="margin-top:8px">

                                Código de rastreio:
                                {{ $redemption->tracking_code }}

                                @if ($redemption->tracking_url)
                                    <br>

                                    <a href="{{ $redemption->tracking_url }}" target="_blank" rel="noopener noreferrer"
                                        style="color:#f0c36a">
                                        Acompanhar entrega
                                    </a>
                                @endif

                            </div>
                        @endif

                    </div>

                    @if ($loop->last && $loop->count > 1)
                        </details>
                    @endif

                    @empty

                        <p class="small">
                            Você ainda não realizou nenhum resgate.
                            Suas futuras solicitações aparecerão aqui.
                        </p>
                    @endforelse

                </div>

            @endauth

            <!-- JOGOS -->

            <a href="/jogos" class="explore-button">
                🎮 {{ __('messages.explorar_jogos') }}
            </a>

        </div>

        <!-- MODAL LOGIN -->

        <div id="loginModal" class="modal-overlay" onclick="closeLoginOutside(event)">

            <div class="modal-box modal-center">

                <h2>⚓ {{ __('messages.enter_port') }}</h2>

                <p>
                    {{ __('messages.login_description') }}
                </p>

                <a href="{{ route('auth.tiktok.redirect') }}" class="tiktok-login">
                    🎵 {{ __('messages.login_tiktok') }}
                </a>

                <p style="margin:18px 0 6px; font-size:.9rem; opacity:.75;">
                    {{ __('messages.no_account') }}
                </p>

                <a href="https://www.tiktok.com/d/1/ZS9S8keJLaYsX-0qRmh/" target="_blank" rel="noopener noreferrer"
                    class="create-account-link">
                    {{ __('messages.create_account') }} →
                </a>

                <div class="close-modal" onclick="closeLoginModal()">
                    {{ __('messages.cancel') }}
                </div>

            </div>

        </div>

        <!-- MODAL RESGATE -->

        @auth

            <div id="redemptionModal" class="modal-overlay" onclick="closeRedemptionOutside(event)">

                <div class="modal-box">

                    <h2>🎁 Confirmar resgate</h2>

                    <p>
                        Preencha os dados para que possamos organizar a entrega da sua recompensa.
                    </p>

                    <div id="selectedProduct" style="color:#f0c36a;font-weight:bold;margin-bottom:15px"></div>

                    <form method="POST" action="{{ route('redemptions.store') }}">

                        @csrf

                        <input type="hidden" name="product_id" id="redemptionProductId" value="{{ old('product_id') }}">

                        <input type="hidden" name="idempotency_key" id="idempotencyKey"
                            value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

                        <div class="form-group">

                            <label for="recipient_name">
                                Nome completo do destinatário *
                            </label>

                            <input type="text" id="recipient_name" name="recipient_name" maxlength="150" required
                                value="{{ old('recipient_name') }}">

                        </div>

                        <div class="form-group">

                            <label for="contact_preference">
                                Como prefere ser contatado? *
                            </label>

                            <select id="contact_preference" name="contact_preference" required>

                                <option value="whatsapp" @selected(old('contact_preference', 'whatsapp') === 'whatsapp')>
                                    WhatsApp
                                </option>

                                <option value="phone" @selected(old('contact_preference') === 'phone')>
                                    Telefone
                                </option>

                                <option value="email" @selected(old('contact_preference') === 'email')>
                                    E-mail
                                </option>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="recipient_phone">
                                Telefone / WhatsApp
                            </label>

                            <input type="tel" id="recipient_phone" name="recipient_phone" maxlength="40"
                                value="{{ old('recipient_phone') }}" placeholder="+55 41 99999-9999">

                        </div>

                        <div class="form-group">

                            <label for="recipient_email">
                                E-mail
                            </label>

                            <input type="email" id="recipient_email" name="recipient_email" maxlength="254"
                                value="{{ old('recipient_email') }}" placeholder="seuemail@exemplo.com">

                        </div>

                        <div id="pixFields" hidden>

                            <div class="form-group">
                                <label for="pix_key_type">Tipo da chave PIX *</label>

                                <select id="pix_key_type" name="pix_key_type" disabled>
                                    <option value="">Selecione</option>
                                    <option value="cpf" @selected(old('pix_key_type') === 'cpf')>CPF</option>
                                    <option value="cnpj" @selected(old('pix_key_type') === 'cnpj')>CNPJ</option>
                                    <option value="email" @selected(old('pix_key_type') === 'email')>E-mail</option>
                                    <option value="phone" @selected(old('pix_key_type') === 'phone')>Telefone</option>
                                    <option value="random" @selected(old('pix_key_type') === 'random')>Chave aleatória</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="pix_key">Chave PIX *</label>

                                <input type="text" id="pix_key" name="pix_key" maxlength="255"
                                    value="{{ old('pix_key') }}" disabled autocomplete="off"
                                    placeholder="Informe sua chave PIX">
                            </div>

                            <div class="form-group">
                                <label>
                                    <input type="checkbox" id="pix_key_ownership" name="pix_key_ownership" value="1"
                                        @checked(old('pix_key_ownership')) disabled>
                                    Confirmo que esta chave PIX pertence a mim.
                                </label>
                            </div>

                            <div class="form-note">
                                O pagamento será realizado manualmente após a aprovação do resgate.
                                Confira sua chave antes de confirmar.
                            </div>

                        </div>

                        <div id="physicalDeliveryFields">

                            <div class="form-group">
                                <label for="country_code">País *</label>

                                <select id="country_code" name="country_code" required>
                                    <option value="BR" @selected(old('country_code', 'BR') === 'BR')>Brasil</option>
                                    <option value="US" @selected(old('country_code') === 'US')>Estados Unidos</option>
                                    <option value="PT" @selected(old('country_code') === 'PT')>Portugal</option>
                                    <option value="CA" @selected(old('country_code') === 'CA')>Canadá</option>
                                    <option value="GB" @selected(old('country_code') === 'GB')>Reino Unido</option>
                                    <option value="AU" @selected(old('country_code') === 'AU')>Austrália</option>
                                </select>
                            </div>

                            <div class="form-row">

                                <div class="form-group">
                                    <label for="postal_code">CEP / Código postal</label>

                                    <input type="text" id="postal_code" name="postal_code" maxlength="30"
                                        value="{{ old('postal_code') }}">
                                </div>

                                <div class="form-group">
                                    <label for="region">Estado / Região</label>

                                    <input type="text" id="region" name="region" maxlength="100"
                                        value="{{ old('region') }}">
                                </div>

                            </div>

                            <div class="form-group">
                                <label for="city">Cidade *</label>

                                <input type="text" id="city" name="city" maxlength="120" required
                                    value="{{ old('city') }}">
                            </div>

                            <div class="form-group">
                                <label for="locality">Bairro / Localidade</label>

                                <input type="text" id="locality" name="locality" maxlength="120"
                                    value="{{ old('locality') }}">
                            </div>

                            <div class="form-group">
                                <label for="address_line1">Endereço completo *</label>

                                <input type="text" id="address_line1" name="address_line1" maxlength="255" required
                                    value="{{ old('address_line1') }}" placeholder="Rua, número e referência">
                            </div>

                            <div class="form-group">
                                <label for="address_line2">Complemento</label>

                                <input type="text" id="address_line2" name="address_line2" maxlength="255"
                                    value="{{ old('address_line2') }}" placeholder="Apartamento, bloco, etc.">
                            </div>

                            <div class="form-group">
                                <label for="delivery_instructions">Instruções adicionais de entrega</label>

                                <textarea id="delivery_instructions" name="delivery_instructions" maxlength="2000">{{ old('delivery_instructions') }}</textarea>
                            </div>

                        </div>

                        <button type="submit" class="form-submit">
                            Confirmar solicitação
                        </button>

                        <button type="button" class="form-cancel" onclick="closeRedemptionModal()">
                            Cancelar
                        </button>

                    </form>

                </div>

            </div>

        @endauth

        <script>
            function openLoginModal() {
                document.getElementById('loginModal').style.display = 'flex';
            }

            function closeLoginModal() {
                document.getElementById('loginModal').style.display = 'none';
            }

            function closeLoginOutside(event) {
                if (event.target.id === 'loginModal') {
                    closeLoginModal();
                }
            }

            function openRedemptionModal(productId, productName, relicPrice, deliveryType) {
                const modal = document.getElementById('redemptionModal');

                if (!modal) {
                    return;
                }

                const isPix = deliveryType === 'pix';
                const isDigital = deliveryType === 'digital';
                const isPhysical = deliveryType === 'physical';

                const pixFields = document.getElementById('pixFields');
                const physicalFields = document.getElementById('physicalDeliveryFields');
                const emailField = document.getElementById('recipient_email');
                const contactPreference = document.getElementById('contact_preference');

                document.getElementById('redemptionProductId').value = productId;

                document.getElementById('selectedProduct').textContent =
                    productName + ' — ' + relicPrice + ' relíquias';

                pixFields.hidden = !isPix;
                physicalFields.hidden = !isPhysical;

                emailField.required = isDigital;

                if (isDigital) {
                    contactPreference.value = 'email';
                }

                pixFields.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.disabled = !isPix;

                    if (
                        field.id === 'pix_key_type' ||
                        field.id === 'pix_key' ||
                        field.id === 'pix_key_ownership'
                    ) {
                        field.required = isPix;
                    }
                });

                physicalFields.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.disabled = !isPhysical;
                });

                if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                    document.getElementById('idempotencyKey').value =
                        window.crypto.randomUUID();
                }

                modal.style.display = 'flex';
            }

            function closeRedemptionModal() {
                document.getElementById('redemptionModal').style.display = 'none';
            }

            function closeRedemptionOutside(event) {
                if (event.target.id === 'redemptionModal') {
                    closeRedemptionModal();
                }
            }

            @if ($errors->any() && Auth::check() && old('product_id'))
                @php
                    $previousProduct = $products->firstWhere('id', (int) old('product_id'));
                @endphp

                @if ($previousProduct)
                    const deliveryType = @json($previousProduct->delivery_type);

                    const isPix = deliveryType === 'pix';
                    const isDigital = deliveryType === 'digital';
                    const isPhysical = deliveryType === 'physical';

                    const modal = document.getElementById('redemptionModal');
                    const pixFields = document.getElementById('pixFields');
                    const physicalFields = document.getElementById('physicalDeliveryFields');
                    const emailField = document.getElementById('recipient_email');
                    const contactPreference = document.getElementById('contact_preference');

                    pixFields.hidden = !isPix;
                    physicalFields.hidden = !isPhysical;

                    emailField.required = isDigital;

                    if (isDigital) {
                        contactPreference.value = 'email';
                    }

                    pixFields.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !isPix;

                        if (
                            field.id === 'pix_key_type' ||
                            field.id === 'pix_key' ||
                            field.id === 'pix_key_ownership'
                        ) {
                            field.required = isPix;
                        }
                    });

                    physicalFields.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !isPhysical;
                    });

                    document.getElementById('selectedProduct').textContent =
                        @json($previousProduct->name) + ' — ' +
                        @json($previousProduct->relic_price) + ' relíquias';

                    modal.style.display = 'flex';
                @endif
            @endif
        </script>

        @guest
            <script>
                document.addEventListener('DOMContentLoaded', async function() {
                    const telegram = window.Telegram?.WebApp;

                    if (!telegram || !telegram.initData) {
                        return;
                    }

                    telegram.ready();
                    telegram.expand();

                    try {
                        const response = await fetch('/auth/telegram', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document
                                    .querySelector('meta[name="csrf-token"]')
                                    .getAttribute('content')
                            },
                            body: JSON.stringify({
                                initData: telegram.initData
                            })
                        });

                        const result = await response.json();

                        if (!response.ok) {
                            throw new Error(
                                result.message || 'Não foi possível autenticar pelo Telegram.'
                            );
                        }

                        if (result.success && result.redirect) {
                            window.location.replace(result.redirect);
                            return;
                        }

                        throw new Error('Resposta inesperada do servidor.');

                    } catch (error) {
                        console.error('Telegram Auth:', error);
                        alert('Não foi possível entrar pelo Telegram. Tente novamente.');
                    }
                });
            </script>
        @endguest

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const button = document.getElementById('monetag-watch-button');
                const status = document.getElementById('monetag-status');

                if (!button || !status) {
                    return;
                }

                const wait = (ms) => new Promise(resolve => setTimeout(resolve, ms));

                button.addEventListener('click', async function() {
                    const telegram = window.Telegram?.WebApp;

                    if (!telegram || !telegram.initData) {
                        status.textContent = 'Abra o ClickPremio pelo Telegram para assistir aos anúncios.';
                        return;
                    }

                    if (typeof window.show_9543211 !== 'function') {
                        status.textContent =
                            'O anúncio ainda está carregando. Tente novamente em instantes.';
                        return;
                    }

                    button.disabled = true;
                    status.textContent = 'Preparando anúncio...';

                    try {
                        const response = await fetch('/monetag/start', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document
                                    .querySelector('meta[name="csrf-token"]')
                                    .getAttribute('content')
                            }
                        });

                        const event = await response.json();

                        if (!response.ok) {
                            throw new Error(event.message || 'Não foi possível iniciar o anúncio.');
                        }

                        status.textContent = 'Carregando anúncio...';

                        await window.show_9543211({
                            ymid: event.ymid,
                            requestVar: 'monetag'
                        });

                        status.textContent = 'Anúncio encerrado. Aguardando confirmação da recompensa...';

                        for (let attempt = 0; attempt < 30; attempt++) {
                            await wait(2000);

                            const statusResponse = await fetch(
                                '/monetag/status/' + encodeURIComponent(event.ymid), {
                                    credentials: 'same-origin',
                                    headers: {
                                        'Accept': 'application/json'
                                    }
                                }
                            );

                            if (!statusResponse.ok) {
                                throw new Error('Não foi possível consultar a recompensa.');
                            }

                            const result = await statusResponse.json();

                            if (result.status === 'rewarded') {
                                status.textContent = '🎉 100 moedas creditadas na sua carteira!';
                                await wait(1500);
                                window.location.reload();
                                return;
                            }

                            if (result.status === 'non_valued') {
                                status.textContent =
                                    'Aguardando confirmação final do anúncio...';
                                continue;
                            }

                            if (result.status === 'expired') {
                                status.textContent = 'O prazo para confirmação deste anúncio expirou.';
                                return;
                            }
                        }

                        status.textContent =
                            'A confirmação ainda está pendente. Seu saldo será atualizado quando o servidor receber o postback.';

                    } catch (error) {
                        console.error('Monetag:', error);
                        status.textContent =
                            'Não foi possível concluir ou confirmar o anúncio. Tente novamente mais tarde.';
                    } finally {
                        button.disabled = false;
                    }
                });
            });
        </script>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const telegram = window.Telegram?.WebApp;

                if (!telegram || !telegram.initData) {
                    return;
                }

                telegram.ready();
                telegram.expand();
            });
        </script>

    </body>

    </html>
