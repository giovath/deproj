<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração | Editar produto</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            min-height: 100vh;
            background: #17110b;
            color: #f5deb3;
            font-family: Arial, sans-serif;
        }

        .container {
            width: 100%;
            max-width: 850px;
            margin: auto;
            padding: 28px;
            background: #24180e;
            border: 1px solid rgba(212, 170, 74, .3);
            border-radius: 18px;
        }

        h1,
        h2 {
            color: #f0c36a;
        }

        h1 {
            margin-top: 0;
        }

        h2 {
            margin-top: 30px;
            font-size: 1.1rem;
        }

        .subtitle,
        .hint,
        small {
            color: #c8b18a;
        }

        .field {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            color: #e8c982;
        }

        input:not([type="checkbox"]),
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid rgba(212, 170, 74, .35);
            border-radius: 8px;
            background: #17110b;
            color: #fff2d2;
            font: inherit;
        }

        textarea {
            resize: vertical;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .total {
            padding: 14px;
            border: 1px solid rgba(212, 170, 74, .3);
            border-radius: 8px;
            color: #f0c36a;
            font-size: 1.2rem;
            font-weight: bold;
        }

        .checkbox-field label {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-field input {
            width: 18px;
            height: 18px;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .action {
            display: inline-block;
            padding: 11px 16px;
            border: 1px solid rgba(212, 170, 74, .4);
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            background: transparent;
            color: #f0c36a;
            font: inherit;
        }

        .primary {
            background: #8c6425;
            border-color: #c99b45;
            color: #fff2d2;
        }

        .alert {
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
            background: #4b1c1c;
            color: #ffd0d0;
        }

        @media (max-width: 600px) {
            body {
                padding: 10px;
            }

            .container {
                padding: 18px 14px;
            }

            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <main class="container">
        <h1>Editar produto</h1>
        <p class="subtitle">
            Atualize os dados de {{ $product->name }}.
        </p>

        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.products._form', [
                'product' => $product,
                'submitLabel' => 'Salvar alterações',
            ])
        </form>
    </main>
</body>

</html>
