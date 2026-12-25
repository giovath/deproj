<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @include('partials.analytics')

    <link rel="stylesheet" href="{{ asset('css/games.css') }}">

    <title>Catálogo de Jogos</title>


</head>


<body>


    <div class="container">



        <h1>
            🎮 Catálogo de Jogos
        </h1>

        <div style="margin-bottom: 20px; text-align: left;">
            <a href="/porto"
                style="
        display: inline-block;
        padding: 10px 16px;
        background: #2757b8;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: bold;
    ">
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



            <button id="buyParticipationButton">

                ⚓ Comprar Participação (100 moedas)

            </button>



        </div>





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

                    coins.innerText =
                        data.coins;


                    participation.innerText =
                        data.participations;

                    if (data.relics !== undefined) {
                        relics.innerText = data.relics;
                    }


                    alert('Participação adquirida!');


                });


        });
    </script>



</body>

</html>
