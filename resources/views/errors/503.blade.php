<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Premio.click — Voltamos em breve!</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#49321e">

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;

            background:
                linear-gradient(rgba(35, 24, 13, .30),
                    rgba(35, 24, 13, .48)),
                url('/images/treasure-map.webp') center center / cover fixed;

            font-family: Georgia, 'Times New Roman', serif;
            color: #49321e;
        }

        .notice {
            width: 100%;
            max-width: 540px;
            padding: 38px 32px;
            text-align: center;

            background: rgba(248, 233, 195, .95);
            border: 3px solid #b58a48;
            border-radius: 18px;

            box-shadow:
                0 12px 40px rgba(0, 0, 0, .35),
                inset 0 0 25px rgba(125, 83, 35, .12);
        }

        .brand {
            width: 150px;
            height: 150px;
            object-fit: contain;
            margin: 0 auto 12px;
            display: block;
            filter: drop-shadow(0 5px 5px rgba(70, 43, 16, .22));
        }

        .eyebrow {
            margin: 0 0 10px;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #94703b;
        }

        h1 {
            margin: 0 0 18px;
            font-size: clamp(27px, 5vw, 36px);
            line-height: 1.15;
            color: #50351e;
        }

        .description {
            margin: 0 auto 24px;
            max-width: 420px;
            font-size: 16px;
            line-height: 1.7;
            color: #674b30;
        }

        .return-date {
            padding: 18px 12px;
            margin: 24px 0;

            border-top: 1px dashed #a78651;
            border-bottom: 1px dashed #a78651;
        }

        .return-date span {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            letter-spacing: 2px;
            font-weight: bold;
            color: #896438;
        }

        .return-date strong {
            display: block;
            font-size: clamp(22px, 5vw, 29px);
            color: #77501e;
        }

        .thanks {
            margin: 22px 0;
            font-size: 15px;
            line-height: 1.6;
            color: #674b30;
        }

        .telegram {
            display: inline-block;
            padding: 13px 22px;
            border-radius: 8px;

            background: #76502d;
            color: #fff4d9;

            text-decoration: none;
            font-family: Arial, sans-serif;
            font-size: 14px;
            font-weight: bold;

            transition: background .2s ease;
        }

        .telegram:hover {
            background: #543719;
        }

        @media (max-width: 480px) {
            body {
                padding: 14px;
                background-attachment: scroll;
            }

            .notice {
                padding: 28px 20px;
            }

            .brand {
                width: 125px;
                height: 125px;
            }
        }
    </style>
</head>

<body>

    <main class="notice">

        <p class="eyebrow">Premio.click</p>

        <img class="brand" src="/images/chest-closed.webp" alt="Premio.click">

        <h1>Uma breve pausa na aventura!</h1>

        <p class="description">
            Estamos organizando tudo para preparar
            nosso próximo capítulo.

            Em breve, suas aventuras e recompensas
            estarão de volta!
        </p>

        <div class="return-date">
            <span>MARQUE NO SEU MAPA</span>
            <strong>01 de janeiro de 2027</strong>
        </div>

        <p class="thanks">
            Agradecemos sua paciência e esperamos
            encontrar você novamente em breve!
        </p>

        <a class="telegram" href="https://t.me/clickpremio" target="_blank" rel="noopener noreferrer">
            Acompanhe pelo Telegram
        </a>

    </main>

</body>

</html>
