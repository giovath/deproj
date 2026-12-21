<!DOCTYPE html>
<html lang="pt-BR">

<head>
    @include('partials.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resgate #{{ $redemption->id }} | Administração</title>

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
            font-size: 1.1rem;
            margin-top: 28px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(212, 170, 74, .2);
        }

        .field {
            margin: 12px 0;
            line-height: 1.5;
        }

        .field strong {
            color: #d6a84d;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            background: rgba(212, 170, 74, .15);
            color: #f0c36a;
        }

        .panel {
            padding: 18px;
            margin-top: 18px;
            border: 1px solid rgba(212, 170, 74, .2);
            border-radius: 12px;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            color: #d6a84d;
        }

        input {
            width: 100%;
            padding: 11px;
            border: 1px solid rgba(212, 170, 74, .35);
            border-radius: 7px;
            background: #17110b;
            color: #f5deb3;
        }

        button {
            margin-top: 14px;
            padding: 11px 17px;
            border: 1px solid #d6a84d;
            border-radius: 8px;
            background: rgba(212, 170, 74, .15);
            color: #f0c36a;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: rgba(212, 170, 74, .3);
        }

        .danger {
            border-color: #b95d5d;
            color: #ffb0b0;
            background: rgba(185, 93, 93, .12);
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

        a {
            color: #f0c36a;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        @media (max-width: 600px) {
            body {
                padding: 10px;
            }

            .container {
                padding: 18px;
            }
        }
    </style>
</head>

<body>
    <main class="container">
        <h1>Resgate #{{ $redemption->id }}</h1>

        <div class="field">
            Status:
            <span class="status">{{ $redemption->status }}</span>
        </div>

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

        <h2>Produto e solicitação</h2>

        <div class="field"><strong>Produto:</strong> {{ $redemption->product_name }}</div>

        <div class="field">
            <strong>Relíquias utilizadas:</strong>
            {{ number_format($redemption->relics_spent, 0, ',', '.') }}
        </div>

        <div class="field">
            <strong>Data:</strong>
            {{ $redemption->created_at?->format('d/m/Y H:i') }}
        </div>

        <div class="field">
            <strong>Capitão:</strong>
            {{ $redemption->captain?->user?->name ?? 'Capitão #' . $redemption->captain_id }}
        </div>

        <h2>Destinatário</h2>

        <div class="field"><strong>Nome:</strong> {{ $redemption->recipient_name }}</div>

        <div class="field">
            <strong>Contato preferencial:</strong>
            {{ $redemption->contact_preference }}
        </div>

        <div class="field">
            <strong>Telefone:</strong>
            {{ $redemption->recipient_phone ?: 'Não informado' }}
        </div>

        <div class="field">
            <strong>E-mail:</strong>
            {{ $redemption->recipient_email ?: 'Não informado' }}
        </div>

        {{-- Dados específicos de cada modalidade de entrega --}}

        @if ($redemption->delivery_type === 'pix')
            <h2>Dados do PIX</h2>

            <div class="field">
                <strong>Tipo de chave:</strong>
                {{ strtoupper($redemption->pix_key_type ?? 'Não informado') }}
            </div>

            <div class="field">
                <strong>Chave PIX:</strong>
                <span style="word-break:break-all">{{ $redemption->pix_key }}</span>
            </div>

            @if ($redemption->pix_paid_at)
                <div class="field">
                    <strong>Pagamento realizado em:</strong>
                    {{ $redemption->pix_paid_at->format('d/m/Y H:i') }}
                </div>

                <div class="field">
                    <strong>Referência da transação:</strong>
                    {{ $redemption->pix_transaction_id }}
                </div>
            @endif
        @elseif ($redemption->delivery_type === 'physical')
            <h2>Endereço de entrega</h2>

            <div class="field">
                <strong>País:</strong> {{ $redemption->country_code }}
            </div>

            <div class="field">
                <strong>CEP:</strong> {{ $redemption->postal_code ?: 'Não informado' }}
            </div>

            <div class="field">
                <strong>Estado / Região:</strong> {{ $redemption->region ?: 'Não informado' }}
            </div>

            <div class="field">
                <strong>Cidade:</strong> {{ $redemption->city }}
            </div>

            <div class="field">
                <strong>Bairro:</strong> {{ $redemption->locality ?: 'Não informado' }}
            </div>

            <div class="field">
                <strong>Endereço:</strong> {{ $redemption->address_line1 }}
            </div>

            <div class="field">
                <strong>Complemento:</strong> {{ $redemption->address_line2 ?: 'Não informado' }}
            </div>

            <div class="field">
                <strong>Instruções:</strong>
                {{ $redemption->delivery_instructions ?: 'Nenhuma' }}
            </div>
        @elseif ($redemption->delivery_type === 'digital')
            <h2>Gift Card digital</h2>

            <div class="field">
                <strong>Entrega:</strong>
                Código digital enviado ao e-mail informado.
            </div>

            <div class="field">
                <strong>Status do código:</strong>
                {{ $redemption->giftCardCode ? 'Código atribuído' : 'Aguardando atribuição' }}
            </div>
        @endif

        {{-- Rastreamento: somente produtos físicos --}}

        @if ($redemption->delivery_type === 'physical' && ($redemption->shipping_carrier || $redemption->tracking_code))
            <h2>Rastreamento</h2>

            <div class="field">
                <strong>Transportadora:</strong>
                {{ $redemption->shipping_carrier ?: 'Não informado' }}
            </div>

            <div class="field">
                <strong>Código:</strong>
                {{ $redemption->tracking_code ?: 'Não informado' }}
            </div>

            @if ($redemption->tracking_url)
                <div class="field">
                    <strong>Link:</strong>
                    <a href="{{ $redemption->tracking_url }}" target="_blank" rel="noopener noreferrer">
                        Consultar rastreamento
                    </a>
                </div>
            @endif
        @endif

        {{-- Aprovação da solicitação --}}

        @if ($redemption->status === 'requested')
            <section class="panel">
                <h2>Aprovar solicitação</h2>

                <form method="POST" action="{{ route('admin.redemptions.approve', $redemption->id) }}">
                    @csrf
                    <button type="submit">Aprovar resgate</button>
                </form>
            </section>
        @endif

        {{-- Confirmação de pagamento PIX --}}

        @if ($redemption->status === 'approved' && $redemption->delivery_type === 'pix')
            <section class="panel">
                <h2>Registrar pagamento PIX</h2>

                <p>
                    Antes de confirmar, realize a transferência bancária e confira
                    se o valor e a chave do destinatário estão corretos.
                </p>

                <form method="POST" action="{{ route('admin.redemptions.complete-pix', $redemption->id) }}">
                    @csrf

                    <label for="pix_transaction_id">Referência / ID da transação</label>

                    <input id="pix_transaction_id" name="pix_transaction_id" value="{{ old('pix_transaction_id') }}"
                        maxlength="120" required>

                    <button type="submit"
                        onclick="return confirm('Confirma que a transferência PIX já foi realizada e conferida?')">
                        Confirmar pagamento e concluir resgate
                    </button>
                </form>
            </section>
        @endif

        {{-- Registro de envio: somente produtos físicos --}}

        @if ($redemption->status === 'approved' && $redemption->delivery_type === 'physical')
            <section class="panel">
                <h2>Registrar envio</h2>

                <form method="POST" action="{{ route('admin.redemptions.ship', $redemption->id) }}">
                    @csrf

                    <label for="shipping_carrier">Transportadora</label>

                    <input id="shipping_carrier" name="shipping_carrier"
                        value="{{ old('shipping_carrier', $redemption->shipping_carrier) }}" maxlength="100" required>

                    <label for="tracking_code">Código de rastreamento</label>

                    <input id="tracking_code" name="tracking_code"
                        value="{{ old('tracking_code', $redemption->tracking_code) }}" maxlength="100" required>

                    <label for="tracking_url">Link de rastreamento (opcional)</label>

                    <input id="tracking_url" type="url" name="tracking_url"
                        value="{{ old('tracking_url', $redemption->tracking_url) }}" maxlength="2000">

                    <button type="submit">Registrar envio</button>
                </form>
            </section>
        @endif

        {{-- Conclusão manual: somente produtos físicos enviados --}}

        @if ($redemption->status === 'shipped' && $redemption->delivery_type === 'physical')
            <section class="panel">
                <h2>Concluir resgate</h2>

                <form method="POST" action="{{ route('admin.redemptions.complete', $redemption->id) }}">
                    @csrf

                    <button type="submit">Marcar como concluído</button>
                </form>
            </section>
        @endif

        {{-- Cancelamento --}}

        @if (in_array($redemption->status, ['requested', 'approved'], true))
            <section class="panel">
                <h2>Cancelar solicitação</h2>

                <p>
                    As relíquias serão devolvidas à carteira do capitão e o estoque
                    será restaurado, quando aplicável.
                </p>

                <form method="POST" action="{{ route('admin.redemptions.cancel', $redemption->id) }}"
                    onsubmit="return confirm('Confirma o cancelamento e a devolução das relíquias?')">
                    @csrf

                    <button type="submit" class="danger">Cancelar resgate</button>
                </form>
            </section>
        @endif

        <div class="actions" style="margin-top:28px">
            <a href="{{ route('admin.redemptions.index') }}">Voltar à lista</a>
            <a href="{{ url('/porto') }}">Voltar ao Porto</a>
        </div>
    </main>
</body>

</html>
