<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @include('partials.analytics')

    <link rel="stylesheet" href="{{ asset('css/games.css') }}">

    <title>Catálogo de Jogos | ClickPremio</title>

    <style>
        /* Destaques estratégicos */
        .games-page .expedition-highlight {
            margin: 24px 0;
            padding: 22px;
            border-radius: 16px;
            background: linear-gradient(125deg, #0b3447, #10533f);
            border: 1px solid rgba(220, 180, 90, .35);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .15);
        }

        .games-page .expedition-content {
            flex: 1;
        }

        .games-page .expedition-label {
            display: inline-block;
            color: #f4d58a;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .games-page .expedition-highlight h2 {
            color: #ffe2a0;
            font-size: 25px;
            margin-bottom: 9px;
        }

        .games-page .expedition-highlight p {
            color: #e2ece8;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .games-page .expedition-benefit {
            color: #f5d58b;
            font-weight: 700;
            font-size: 14px;
        }

        .games-page .expedition-icon {
            font-size: 65px;
            flex-shrink: 0;
            filter: drop-shadow(0 5px 10px rgba(0, 0, 0, .25));
        }

        .games-page .telegram-highlight {
            margin-top: 30px;
            padding: 22px;
            border-radius: 16px;
            background: linear-gradient(120deg, #102e42, #17445b);
            border: 1px solid rgba(65, 170, 220, .3);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .games-page .telegram-content {
            flex: 1;
        }

        .games-page .telegram-highlight h2 {
            color: #b9e7ff;
            font-size: 20px;
            margin-bottom: 8px;
        }

        .games-page .telegram-highlight p {
            color: #dceaf1;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .games-page .telegram-benefit {
            color: #9bd7f6;
            font-weight: 700;
            font-size: 14px;
        }

        .games-page .telegram-button {
            display: inline-block;
            background: #279bd7;
            color: #fff;
            text-decoration: none;
            padding: 12px 19px;
            border-radius: 9px;
            font-weight: 700;
            white-space: nowrap;
            transition: background .2s, transform .2s;
        }

        .games-page .telegram-button:hover {
            background: #1686c0;
            transform: translateY(-2px);
        }

        @media (max-width: 600px) {

            .games-page .expedition-highlight,
            .games-page .telegram-highlight {
                padding: 18px;
                gap: 12px;
            }

            .games-page .expedition-highlight h2 {
                font-size: 21px;
            }

            .games-page .expedition-icon {
                font-size: 45px;
            }

            .games-page .telegram-highlight {
                flex-direction: column;
                align-items: flex-start;
            }

            .games-page .telegram-button {
                width: 100%;
                text-align: center;
                box-sizing: border-box;
            }
        }
    </style>

</head>

<body class="games-page">

    <div class="container">

        <h1>
            🎮 Catálogo de Jogos
        </h1>

        <div class="navigation">
            <a href="/porto" class="map-return">
                ← Voltar ao Porto
            </a>
        </div>

        <div class="top-panel">

            <div class="stats">

                <div class="stat">
                    💰 Moedas
                    <br>
                    <strong id="coins">
                        {{ $wallet?->coins ?? 0 }}
                    </strong>
                </div>

                <div class="stat">
                    ⚓ Participações
                    <br>
                    <strong id="participations">
                        {{ $wallet?->participations ?? 0 }}
                    </strong>
                </div>

                <div class="stat">
                    🏺 Relíquias
                    <br>
                    <strong id="relics">
                        {{ $wallet?->relics ?? 0 }}
                    </strong>
                </div>

            </div>

            <p>
                Cada participação permite iniciar uma Expedição Premiada e conquistar Relíquias.
            </p>

            <button id="buyParticipationButton" class="buy-button">
                ⚓ Comprar Participação (100 moedas)
            </button>

        </div>

        <!-- Destaque da Expedição Premiada -->
        <section class="expedition-highlight">

            <div class="expedition-content">

                <span class="expedition-label">
                    ⚓ Uma oportunidade a cada expedição
                </span>

                <h2>
                    Até 1.000 relíquias em 5 minutos!
                </h2>

                <p>
                    Participe de uma expedição, aguarde 5 minutos
                    e conquiste relíquias para trocar por recompensas
                    no catálogo.
                </p>

                <div class="expedition-benefit">
                    🏺 Toda expedição concluída garante relíquias.
                    Os valores podem variar.
                </div>

            </div>

            <div class="expedition-icon">
                💎
            </div>

        </section>

        <!-- Catálogo de jogos -->
        <div class="games">

            @foreach ($games as $game)
                <div class="card">

                    <img src="{{ $game->cover }}">

                    <h2>
                        {{ $game->title }}
                    </h2>

                    <p>
                        {{ $game->category }}
                    </p>

                    <form method="GET" action="/jogo/{{ $game->id }}">

                        <button class="free" data-event="game_start">
                            🎮 Jogar Livremente
                        </button>

                    </form>

                    <form method="POST" action="/expedicao/iniciar/{{ $game->id }}">

                        @csrf

                        <button>
                            ⚓ Expedição Premiada
                        </button>

                    </form>

                </div>
            @endforeach

        </div>

        <!-- Chamada para o Telegram -->
        <section class="telegram-highlight">

            <div class="telegram-content">

                <h2>
                    ✈️ Descubra mais pelo Telegram
                </h2>

                <p>
                    Continue sua jornada pelo Telegram e aproveite
                    anúncios recompensados para conquistar moedas
                    adicionais e participar de outras atividades.
                </p>

                <div class="telegram-benefit">
                    💰 Ganhe 100 moedas por anúncio recompensado confirmado.
                </div>

            </div>

            <a href="https://t.me/clickpremio_bot" target="_blank" rel="noopener noreferrer" class="telegram-button">
                Acessar Telegram →
            </a>

        </section>

    </div>

    <script>
        const buyButton =
            document.getElementById('buyParticipationButton');

        const participation =
            document.getElementById('participations');

        const coins =
            document.getElementById('coins');

        const relics =
            document.getElementById('relics');

        buyButton.addEventListener('click', () => {

            fetch('/jogos/comprar-participacao', {

                    method: 'POST',

                    headers: {

                        'Content-Type': 'application/json',

                        'X-CSRF-TOKEN': '{{ csrf_token() }}'

                    }

                })

                .then(response => response.json())

                .then(data => {

                    if (!data.success) {

                        alert(data.message);

                        return;

                    }

                    coins.innerText = data.coins;

                    participation.innerText = data.participations;

                    if (data.relics !== undefined) {
                        relics.innerText = data.relics;
                    }

                    alert('Participação adquirida!');

                });

        });
    </script>

</body>

</html>
