@php
    $product = $product ?? null;

    $moneyValue = function ($cents) {
        return number_format(($cents ?? 0) / 100, 2, '.', '');
    };
@endphp

<div class="field">
    <label for="name">Nome do produto *</label>
    <input id="name" type="text" name="name" maxlength="255" value="{{ old('name', $product?->name) }}" required>
</div>

<div class="field">
    <label for="description">Descrição</label>
    <textarea id="description" name="description" rows="4">{{ old('description', $product?->description) }}</textarea>
</div>

<div class="field">
    <label for="image">Imagem da recompensa</label>

    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">

    <small>
        Formatos aceitos: JPG, PNG, WebP e GIF. Tamanho máximo: 5 MB.
        Na edição, deixe vazio para manter a imagem atual.
    </small>

    <div id="image-preview-container" style="margin-top: 12px; {{ $product?->image_url ? '' : 'display:none;' }}">

        <img id="image-preview" src="{{ $product?->image_url ?? '' }}" alt="Prévia da imagem do produto"
            style="display:block; max-width:240px; max-height:180px; object-fit:contain; border-radius:8px;">
    </div>
</div>

<div class="field">
    <label for="external_product_url">Link externo do produto (opcional)</label>
    <input id="external_product_url" type="url" name="external_product_url"
        value="{{ old('external_product_url', $product?->external_product_url) }}" placeholder="https://...">
    <small>
        Link para TikTok Shop, loja parceira ou outra página externa de compra.
    </small>
</div>

<div class="field">
    <label for="delivery_type">Modalidade de entrega *</label>

    <select id="delivery_type" name="delivery_type" required>
        <option value="physical" @selected(old('delivery_type', $product?->delivery_type ?? 'physical') === 'physical')>
            Entrega física
        </option>

        <option value="pix" @selected(old('delivery_type', $product?->delivery_type ?? 'physical') === 'pix')>
            PIX (ClickCard)
        </option>

        <option value="digital" @selected(old('delivery_type', $product?->delivery_type ?? 'physical') === 'digital')>
            Gift Card digital
        </option>
    </select>

    <small id="delivery-type-help">
        Produtos físicos exigem endereço de entrega.
        Produtos PIX exigem uma chave PIX do destinatário.
        Gift Cards digitais são entregues por e-mail.
    </small>
</div>

<h2>Custos do produto</h2>

<p class="hint">
    Informe os valores em reais. O sistema armazenará os custos em centavos.
</p>

<div class="grid">
    <div class="field">
        <label for="acquisition_cost">Custo de aquisição (R$) *</label>
        <input id="acquisition_cost" type="number" name="acquisition_cost" min="0" max="99999999.99"
            step="0.01" value="{{ old('acquisition_cost', $moneyValue($product?->acquisition_cost)) }}" required>
    </div>

    <div class="field">
        <label for="shipping_cost">Frete (R$) *</label>
        <input id="shipping_cost" type="number" name="shipping_cost" min="0" max="99999999.99" step="0.01"
            value="{{ old('shipping_cost', $moneyValue($product?->shipping_cost)) }}" required>
    </div>

    <div class="field">
        <label for="additional_cost">Custos adicionais (R$) *</label>
        <input id="additional_cost" type="number" name="additional_cost" min="0" max="99999999.99"
            step="0.01" value="{{ old('additional_cost', $moneyValue($product?->additional_cost)) }}" required>
    </div>
</div>

<div class="field">
    <label>Custo total estimado</label>
    <div class="total" id="total-cost">R$ 0,00</div>
</div>

<h2>Condições de resgate</h2>

<div class="grid">
    <div class="field">
        <label for="relic_price">Preço em relíquias *</label>
        <input id="relic_price" type="number" name="relic_price" min="1" step="1"
            value="{{ old('relic_price', $product?->relic_price) }}" required>
    </div>

    <div class="field">
        <label for="stock">Estoque tradicional</label>
        <input id="stock" type="number" name="stock" min="0" step="1"
            value="{{ old('stock', $product?->stock) }}" placeholder="Deixe vazio para ilimitado">

        <small id="stock-help">
            Zero significa esgotado. Vazio significa ilimitado.
        </small>
    </div>

    <div class="field">
        <label for="sort_order">Ordem de exibição</label>
        <input id="sort_order" type="number" name="sort_order" min="0" step="1"
            value="{{ old('sort_order', $product?->sort_order ?? 0) }}">
    </div>
</div>

<h2>Período de disponibilidade</h2>

<div class="grid">
    <div class="field">
        <label for="starts_at">Início</label>
        <input id="starts_at" type="datetime-local" name="starts_at"
            value="{{ old('starts_at', $product?->starts_at?->format('Y-m-d\TH:i')) }}">
    </div>

    <div class="field">
        <label for="ends_at">Encerramento</label>
        <input id="ends_at" type="datetime-local" name="ends_at"
            value="{{ old('ends_at', $product?->ends_at?->format('Y-m-d\TH:i')) }}">
    </div>
</div>

<div class="field checkbox-field">
    <label>
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? false))>
        Produto ativo e disponível para resgate
    </label>
</div>

<div class="actions">
    <button type="submit" class="action primary">
        {{ $submitLabel }}
    </button>

    <a href="{{ route('admin.products.index') }}" class="action">
        Cancelar
    </a>
</div>

<script>
    (() => {
        const fields = [
            document.getElementById('acquisition_cost'),
            document.getElementById('shipping_cost'),
            document.getElementById('additional_cost')
        ];

        const output = document.getElementById('total-cost');
        const deliveryType = document.getElementById('delivery_type');
        const stock = document.getElementById('stock');
        const stockHelp = document.getElementById('stock-help');
        const deliveryHelp = document.getElementById('delivery-type-help');
        const imageInput = document.getElementById('image');
        const imagePreview = document.getElementById('image-preview');
        const imagePreviewContainer = document.getElementById('image-preview-container');

        imageInput.addEventListener('change', function() {
            const file = this.files[0];

            if (!file) {
                return;
            }

            const previewUrl = URL.createObjectURL(file);

            imagePreview.src = previewUrl;
            imagePreviewContainer.style.display = 'block';
        });

        function updateTotal() {
            const total = fields.reduce((sum, field) => {
                const value = Number(field.value || 0);
                return sum + (Number.isFinite(value) ? value : 0);
            }, 0);

            output.textContent = total.toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });
        }

        function updateDeliveryFields() {
            const isDigital = deliveryType.value === 'digital';
            const isPix = deliveryType.value === 'pix';

            stock.disabled = isDigital;

            if (isDigital) {
                stockHelp.textContent =
                    'Não utilizado. A disponibilidade será controlada pelos códigos cadastrados no estoque digital.';

                deliveryHelp.textContent =
                    'Gift Cards digitais são entregues por e-mail. Cadastre os códigos separadamente no estoque digital.';
            } else if (isPix) {
                stockHelp.textContent =
                    'Zero significa esgotado. Vazio significa ilimitado.';

                deliveryHelp.textContent =
                    'Resgates PIX exigem uma chave PIX do destinatário.';
            } else {
                stockHelp.textContent =
                    'Zero significa esgotado. Vazio significa ilimitado.';

                deliveryHelp.textContent =
                    'Produtos físicos exigem endereço de entrega.';
            }
        }

        fields.forEach(field => {
            field.addEventListener('input', updateTotal);
        });

        deliveryType.addEventListener('change', updateDeliveryFields);

        updateTotal();
        updateDeliveryFields();
    })();
</script>
