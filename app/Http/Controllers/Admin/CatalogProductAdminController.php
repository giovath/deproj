<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Controller;
use App\Models\CatalogProduct;
use App\Models\GiftCardCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CatalogProductAdminController extends Controller
{
    private const MAX_INTEGER = 2147483647;

    public function index()
    {
        $products = CatalogProduct::query()
            ->withCount('redemptions')
            ->addSelect([
                'available_codes_count' => GiftCardCode::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'gift_card_codes.catalog_product_id',
                        'catalog_products.id'
                    )
                    ->whereNull('gift_card_codes.relic_redemption_id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.create');
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $uploadedPath = null;

        if ($request->hasFile('image')) {
            $uploadedPath = $this->uploadImage($request);
            $data['image_url'] = Storage::disk('r2')->url($uploadedPath);
        }

        try {
            CatalogProduct::create($data);
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                Storage::disk('r2')->delete($uploadedPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produto cadastrado com sucesso.');
    }

    public function edit(int $id)
    {
        $product = CatalogProduct::findOrFail($id);

        return view('admin.products.edit', compact('product'));
    }

    public function update(Request $request, int $id)
    {
        $product = CatalogProduct::findOrFail($id);

        $data = $this->validatedData($request);

        $previousImageUrl = $product->image_url;
        $uploadedPath = null;

        if ($request->hasFile('image')) {
            $uploadedPath = $this->uploadImage($request);
            $data['image_url'] = Storage::disk('r2')->url($uploadedPath);
        }

        try {
            $product->update($data);
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                Storage::disk('r2')->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($uploadedPath !== null) {
            $this->deletePreviousR2Image($previousImageUrl);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produto atualizado com sucesso.');
    }

    public function toggleStatus(int $id)
    {
        $product = CatalogProduct::findOrFail($id);

        $product->update([
            'is_active' => !$product->is_active,
        ]);

        $message = $product->is_active
            ? 'Produto ativado com sucesso.'
            : 'Produto desativado com sucesso.';

        return back()->with('success', $message);
    }

    private function uploadImage(Request $request): string
    {
        $file = $request->file('image');

        $extension = $file->extension();
        $filename = Str::uuid() . '.' . $extension;

        $path = Storage::disk('r2')->putFileAs(
            'products',
            $file,
            $filename
        );

        if ($path === false) {
            throw new \RuntimeException(
                'Não foi possível enviar a imagem para o Cloudflare R2.'
            );
        }

        return $path;
    }

    private function deletePreviousR2Image(?string $imageUrl): void
    {
        if (!$imageUrl) {
            return;
        }

        $publicUrl = config('filesystems.disks.r2.url');

        if (!$publicUrl) {
            return;
        }

        $imageHost = parse_url($imageUrl, PHP_URL_HOST);
        $publicHost = parse_url($publicUrl, PHP_URL_HOST);
        $imagePath = parse_url($imageUrl, PHP_URL_PATH);

        if (
            !$imageHost ||
            !$publicHost ||
            strtolower($imageHost) !== strtolower($publicHost) ||
            !$imagePath
        ) {
            return;
        }

        if (!preg_match(
            '#^/products/[0-9a-f-]{36}\.(jpg|jpeg|png|webp|gif)$#i',
            $imagePath
        )) {
            return;
        }

        Storage::disk('r2')->delete(ltrim($imagePath, '/'));
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'delivery_type' => [
                'required',
                'string',
                'in:physical,pix,digital',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,jpg,png,webp,gif',
                'max:5120',
            ],

            'external_product_url' => [
                'nullable',
                'url',
                'max:2000',
            ],

            'acquisition_cost' => [
                'required',
                'regex:/^\d{1,8}([,.]\d{1,2})?$/',
            ],

            'shipping_cost' => [
                'required',
                'regex:/^\d{1,8}([,.]\d{1,2})?$/',
            ],

            'additional_cost' => [
                'required',
                'regex:/^\d{1,8}([,.]\d{1,2})?$/',
            ],

            'relic_price' => [
                'required',
                'integer',
                'min:1',
                'max:' . self::MAX_INTEGER,
            ],

            'stock' => [
                'nullable',
                'integer',
                'min:0',
                'max:' . self::MAX_INTEGER,
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:' . self::MAX_INTEGER,
            ],

            'starts_at' => [
                'nullable',
                'date',
            ],

            'ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],
        ]);

        unset($validated['image']);

        $validated['acquisition_cost'] = $this->moneyToCents(
            $validated['acquisition_cost'],
            'acquisition_cost'
        );

        $validated['shipping_cost'] = $this->moneyToCents(
            $validated['shipping_cost'],
            'shipping_cost'
        );

        $validated['additional_cost'] = $this->moneyToCents(
            $validated['additional_cost'],
            'additional_cost'
        );

        // Produtos digitais controlam estoque pela tabela gift_card_codes.
        $validated['stock'] = $validated['delivery_type'] === 'digital'
            ? null
            : ($validated['stock'] ?? null);

        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    private function moneyToCents(string $value, string $field): int
    {
        $value = str_replace(',', '.', trim($value));

        [$reais, $cents] = array_pad(
            explode('.', $value, 2),
            2,
            '0'
        );

        $cents = str_pad($cents, 2, '0');

        $total = ((int) $reais * 100) + (int) $cents;

        if ($total > self::MAX_INTEGER) {
            throw ValidationException::withMessages([
                $field => 'O valor ultrapassa o limite permitido pelo banco de dados.',
            ]);
        }

        return $total;
    }
}
