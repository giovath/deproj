<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração | Produtos</title>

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
            max-width: 1200px;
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

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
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

        a {
            color: #f0c36a;
        }

        .action {
            display: inline-block;
            padding: 9px 13px;
            border: 1px solid rgba(212, 170, 74, .4);
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            background: transparent;
            color: #f0c36a;
            font-size: .85rem;
            white-space: nowrap;
        }

        .action:hover {
            background: rgba(212, 170, 74, .15);
        }

        .primary {
            background: #8c6425;
            border-color: #c99b45;
            color: #fff2d2;
        }

        .danger {
            border-color: rgba(220, 90, 90, .5);
            color: #ffaaaa;
        }

        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: .8rem;
        }

        .active {
            background: #173b25;
            color: #b8efc8;
        }

        .inactive {
            background: #4b1c1c;
            color: #ffd0d0;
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

        form {
            display: inline;
        }

        .muted {
            color: #c8b18a;
            font-size: .8rem;
        }

        .inventory-count {
            display: block;
            margin-bottom: 7px;
            color: #b8efc8;
            font-weight: bold;
        }

        .actions-cell {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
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
        <h1>Catálogo de produtos</h1>
        <p class="subtitle">Gerencie produtos, custos, estoque e preços de resgate.</p>

        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert error">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="topbar">
            <div>
                <a href="{{ route('admin.redemptions.index') }}">Gerenciar resgates</a>
                <span class="muted"> | </span>
                <a href="{{ url('/porto') }}">Voltar ao Porto</a>
            </div>

            <a class="action primary" href="{{ route('admin.products.create') }}">
                + Cadastrar produto
            </a>
        </div>

        @if ($products->count())
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Custo total</th>
                            <th>Preço</th>
                            <th>Estoque</th>
                            <th>Resgates</th>
                            <th>Status</th>
                            <th>Ordem</th>
                            <th>Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($products as $product)
                            @php
                                $totalCost =
                                    $product->acquisition_cost + $product->shipping_cost + $product->additional_cost;
                            @endphp

                            <tr>
                                <td>
                                    <strong>{{ $product->name }}</strong>

                                    @if ($product->description)
                                        <div class="muted">
                                            {{ \Illuminate\Support\Str::limit($product->description, 65) }}
                                        </div>
                                    @endif
                                </td>

                                <td>
                                    R$ {{ number_format($totalCost / 100, 2, ',', '.') }}
                                </td>

                                <td>
                                    {{ number_format($product->relic_price, 0, ',', '.') }}
                                    relíquias
                                </td>

                                <td>
                                    @if ($product->delivery_type === 'digital')
                                        <span class="inventory-count">
                                            {{ $product->available_codes_count }} disponíveis
                                        </span>
                                        <span class="muted">Estoque digital</span>
                                    @else
                                        {{ $product->stock === null ? 'Ilimitado' : $product->stock }}
                                    @endif
                                </td>

                                <td>{{ $product->redemptions_count }}</td>

                                <td>
                                    @if ($product->is_active)
                                        <span class="status active">Ativo</span>
                                    @else
                                        <span class="status inactive">Inativo</span>
                                    @endif
                                </td>

                                <td>{{ $product->sort_order }}</td>

                                <td>
                                    <div class="actions-cell">
                                        <a class="action" href="{{ route('admin.products.edit', $product->id) }}">
                                            Editar
                                        </a>

                                        @if ($product->delivery_type === 'digital')
                                            <a class="action primary"
                                                href="{{ route('admin.products.gift-cards', $product->id) }}">
                                                Gerenciar códigos
                                            </a>
                                        @endif

                                        <form method="POST"
                                            action="{{ route('admin.products.toggle-status', $product->id) }}"
                                            onsubmit="return confirm('Deseja alterar o status deste produto?')">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                class="action {{ $product->is_active ? 'danger' : '' }}">
                                                {{ $product->is_active ? 'Desativar' : 'Ativar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                {{ $products->links() }}
            </div>
        @else
            <div class="empty">
                Nenhum produto cadastrado.
                <br><br>
                Utilize o botão acima para cadastrar o primeiro produto.
            </div>
        @endif
    </main>
</body>

</html>
