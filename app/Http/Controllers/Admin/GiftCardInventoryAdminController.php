<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogProduct;
use App\Models\GiftCardCode;
use App\Services\GiftCardInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GiftCardInventoryAdminController extends Controller
{
    public function show(int $id)
    {
        $product = CatalogProduct::query()
            ->where('delivery_type', 'digital')
            ->findOrFail($id);

        $availableCount = GiftCardCode::query()
            ->where('catalog_product_id', $product->id)
            ->whereNull('relic_redemption_id')
            ->count();

        $assignedCodes = GiftCardCode::query()
            ->where('catalog_product_id', $product->id)
            ->whereNotNull('relic_redemption_id')
            ->orderByDesc('assigned_at')
            ->paginate(30);

        return view('admin.products.gift-cards', [
            'product' => $product,
            'availableCount' => $availableCount,
            'assignedCount' => GiftCardCode::query()
                ->where('catalog_product_id', $product->id)
                ->whereNotNull('relic_redemption_id')
                ->count(),
            'assignedCodes' => $assignedCodes,
        ]);
    }

    public function store(
        Request $request,
        int $id,
        GiftCardInventoryService $inventoryService
    ) {
        $product = CatalogProduct::query()
            ->where('delivery_type', 'digital')
            ->findOrFail($id);

        $validated = $request->validate([
            'codes' => ['required', 'string', 'max:100000'],
        ]);

        $codes = preg_split('/\r\n|\r|\n/', $validated['codes']);

        $codes = array_values(array_filter(
            array_map('trim', $codes),
            fn($code) => $code !== ''
        ));

        if (count($codes) === 0) {
            return back()
                ->withErrors(['codes' => 'Informe pelo menos um código válido.'])
                ->withInput();
        }

        if (count($codes) > 500) {
            return back()
                ->withErrors(['codes' => 'Cadastre no máximo 500 códigos por operação.'])
                ->withInput();
        }

        try {
            DB::transaction(function () use (
                $product,
                $codes,
                $inventoryService
            ) {
                foreach ($codes as $code) {
                    $inventoryService->addCode($product, $code);
                }
            });
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['codes' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('admin.products.gift-cards', $product->id)
            ->with('success', count($codes) . ' código(s) cadastrado(s) com sucesso.');
    }
}
