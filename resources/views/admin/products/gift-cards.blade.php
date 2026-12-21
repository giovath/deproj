<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estoque digital | {{ $product->name }}</title>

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
            max-width: 1000px;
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

        .subtitle,
        .muted {
            color: #c8b18a;
        }

        .topbar {
            margin-bottom: 24px;
        }

        a {
            color: #f0c36a;
        }

        .action {
            display: inline-block;
            padding: 10px 14px;
            border: 1px solid rgba(212, 170, 74, .4);
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            background: transparent;
            color: #f0c36a;
            font-size: .9rem;
        }

        .primary {
            background: #8c6425;
            border-color: #c99b45;
            color: #fff2d2;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin: 24px 0;
        }

        .stat {
            padding: 20px;
            border: 1px solid rgba(212, 170, 74, .25);
            border-radius: 12px;
            background: rgba(0, 0, 0, .15);
        }

        .stat-label {
            color: #c8b18a;
            font-size: .9rem;
        }

        .stat-value {
            display: block;
            margin-top: 8px;
            color: #f0c36a;
            font-size: 1.8rem;
            font-weight: bold;
        }

        .section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(212, 170, 74, .2);
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-weight: bold;
        }

        textarea {
            width: 100%;
            min-height: 190px;
            padding: 13px;
            border: 1px solid rgba(212, 170, 74, .4);
            border-radius: 8px;
            background: #17110b;
            color: #f5deb3;
            font: inherit;
            resize: vertical;
        }

        textarea:focus {
            outline: 1px solid #d6a84d;
        }

        .hint {
            margin: 9px 0 16px;
            color: #c8b18a;
            font-size: .85rem;
            line-height: 1.5;
        }

        .alert {
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .success {
            background: #173b25;
            color: #b8efc8;
        }

        .error {
            background: #4b1c1c;
            color: #ffd0d0;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        th,
        td {
            padding: 13px 12px;
            border-bottom: 1px solid rgba(212, 170, 74, .15);
            text-align: left;
            font-size: .9rem;
        }

        th {
            color: #d6a84d;
        }

        .empty {
            padding: 24px;
            text-align: center;
            color: #c8b18a;
            border: 1px dashed rgba(212, 170, 74, .3);
            border-radius: 8px;
        }

        .pagination {
            margin-top: 20px;
        }

        .pagination nav {
            display: flex;
            justify-content: center;
        }

        @media (max-width: 600px) {
            body {
                padding: 10px;
            }

            .container {
                padding: 18px 12px;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <main class="container">

        <div class="topbar">
            <a href="{{ route('admin.products.index') }}" class="action">
                ← Voltar aos produtos
            </a>
        </div>

        <h1>Estoque de Gift Cards</h1>

        <p class="subtitle">
            Produto: <strong>{{ $product->name }}</strong>
        </p>

        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="stats">
            <div class="stat">
                <span class="stat-label">Códigos disponíveis</span>
                <span class="stat-value">{{ $availableCount }}</span>
            </div>

            <div class="stat">
                <span class="stat-label">Códigos atribuídos</span>
                <span class="stat-value">{{ $assignedCount }}</span>
            </div>
        </div>

        <section class="section">
            <h2>Cadastrar códigos</h2>

            <p class="hint">
                Cole os códigos abaixo, um por linha.
                Linhas vazias serão ignoradas.
                É possível cadastrar até 500 códigos por operação.
                Se houver algum código duplicado, o lote inteiro será rejeitado.
            </p>

            <form method="POST" action="{{ route('admin.products.gift-cards.store', $product->id) }}">
                @csrf

                <label for="codes">Códigos dos Gift Cards</label>

                <textarea id="codes" name="codes" placeholder="CODIGO-EXEMPLO-001&#10;CODIGO-EXEMPLO-002&#10;CODIGO-EXEMPLO-003"
                    required>{{ old('codes') }}</textarea>

                <p class="hint">
                    Os códigos serão armazenados criptografados.
                    Códigos já cadastrados não poderão ser inseridos novamente.
                </p>

                <button type="submit" class="action primary"
                    onclick="return confirm('Confirma o cadastro destes códigos?')">
                    Cadastrar códigos
                </button>
            </form>
        </section>

        <section class="section">
            <h2>Códigos atribuídos</h2>

            <p class="hint">
                Esta lista identifica os códigos já utilizados em resgates.
                O conteúdo dos códigos não é exibido nesta tela.
            </p>

            @if ($assignedCodes->count())
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Registro</th>
                                <th>ID do resgate</th>
                                <th>Data da atribuição</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($assignedCodes as $giftCard)
                                <tr>
                                    <td>#{{ $giftCard->id }}</td>

                                    <td>
                                        #{{ $giftCard->relic_redemption_id }}
                                    </td>

                                    <td>
                                        {{ $giftCard->assigned_at?->format('d/m/Y H:i') ?? '—' }}
                                    </td>

                                    <td>Entregue</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pagination">
                    {{ $assignedCodes->links() }}
                </div>
            @else
                <div class="empty">
                    Nenhum código foi atribuído ainda.
                </div>
            @endif
        </section>

    </main>
</body>

</html>
