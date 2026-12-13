<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração | Resgates</title>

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
            max-width: 1100px;
            margin: auto;
            padding: 28px;
            background: #24180e;
            border: 1px solid rgba(212, 170, 74, .3);
            border-radius: 18px;
        }

        h1 {
            color: #f0c36a;
            margin-top: 0;
        }

        .subtitle {
            color: #c8b18a;
            margin-bottom: 24px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th,
        td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(212, 170, 74, .15);
            text-align: left;
            font-size: .9rem;
        }

        th {
            color: #d6a84d;
        }

        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            background: rgba(212, 170, 74, .12);
            color: #f0c36a;
            font-size: .8rem;
        }

        a {
            color: #f0c36a;
        }

        .action {
            display: inline-block;
            padding: 9px 13px;
            border: 1px solid rgba(212, 170, 74, .4);
            border-radius: 8px;
            text-decoration: none;
        }

        .action:hover {
            background: rgba(212, 170, 74, .15);
        }

        .empty {
            padding: 30px;
            text-align: center;
            color: #c8b18a;
        }

        .pagination {
            margin-top: 24px;
        }

        .pagination nav {
            display: flex;
            justify-content: center;
        }

        .pagination p {
            color: #c8b18a;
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

        @media (max-width: 600px) {
            body {
                padding: 10px;
            }

            .container {
                padding: 18px 12px;
            }
        }
    </style>
</head>

<body>
    <main class="container">
        <h1>Gerenciamento de resgates</h1>
        <p class="subtitle">Solicitações de produtos do Premio.click</p>

        <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:24px;">
            <a class="action" href="{{ url('/admin/produtos') }}">
                Gerenciar produtos
            </a>

            <a class="action" href="{{ url('/porto') }}">
                Voltar ao Porto
            </a>
        </div>

        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert error">{{ session('error') }}</div>
        @endif

        @if ($redemptions->count())
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Produto</th>
                            <th>Capitão</th>
                            <th>Relíquias</th>
                            <th>Status</th>
                            <th>Data</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($redemptions as $redemption)
                            <tr>
                                <td>#{{ $redemption->id }}</td>
                                <td>{{ $redemption->product_name }}</td>
                                <td>
                                    {{ $redemption->captain?->user?->name ?? 'Capitão #' . $redemption->captain_id }}
                                </td>
                                <td>{{ number_format($redemption->relics_spent, 0, ',', '.') }}</td>
                                <td>
                                    <span class="status">
                                        @switch($redemption->status)
                                            @case('requested')
                                                Solicitado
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
                                    </span>
                                </td>
                                <td>{{ $redemption->created_at?->format('d/m/Y H:i') }}</td>
                                <td>
                                    <a class="action" href="{{ route('admin.redemptions.show', $redemption->id) }}">
                                        Abrir
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                {{ $redemptions->links() }}
            </div>
        @else
            <div class="empty">
                Nenhuma solicitação de resgate foi registrada.
            </div>
        @endif

        <p style="margin-top:28px">
            <a href="{{ url('/porto') }}">Voltar ao Porto</a>
        </p>
    </main>
</body>

</html>
