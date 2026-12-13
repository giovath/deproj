<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RelicRedemption;
use App\Services\RelicRedemptionService;
use Illuminate\Http\Request;
use RuntimeException;

class RelicRedemptionAdminController extends Controller
{
    /**
     * Lista as solicitações de resgate.
     */
    public function index()
    {
        $redemptions = RelicRedemption::query()
            ->with(['captain.user', 'product'])
            ->latest()
            ->paginate(20);

        return view('admin.redemptions.index', compact('redemptions'));
    }

    /**
     * Exibe os detalhes de uma solicitação.
     */
    public function show(int $id)
    {
        $redemption = RelicRedemption::query()
            ->with(['captain.user', 'product'])
            ->findOrFail($id);

        return view('admin.redemptions.show', compact('redemption'));
    }

    /**
     * Aprova uma solicitação.
     */
    public function approve(
        int $id,
        RelicRedemptionService $service
    ) {
        try {
            $service->approve($id);

            return redirect()
                ->route('admin.redemptions.show', $id)
                ->with('success', 'Solicitação aprovada com sucesso.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Registra o envio de um produto.
     */
    public function ship(
        Request $request,
        int $id,
        RelicRedemptionService $service
    ) {
        $validated = $request->validate([
            'shipping_carrier' => [
                'required',
                'string',
                'max:100',
            ],
            'tracking_code' => [
                'required',
                'string',
                'max:100',
            ],
            'tracking_url' => [
                'nullable',
                'url',
                'max:2000',
            ],
        ]);

        try {
            $service->ship(
                $id,
                $validated['shipping_carrier'],
                $validated['tracking_code'],
                $validated['tracking_url'] ?? null
            );

            return redirect()
                ->route('admin.redemptions.show', $id)
                ->with('success', 'Envio registrado com sucesso.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Marca uma solicitação como concluída.
     */
    public function complete(
        int $id,
        RelicRedemptionService $service
    ) {
        try {
            $service->complete($id);

            return redirect()
                ->route('admin.redemptions.show', $id)
                ->with('success', 'Resgate concluído com sucesso.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Registra o pagamento de uma solicitação PIX.
     */
    public function completePix(
        Request $request,
        int $id,
        RelicRedemptionService $service
    ) {
        $validated = $request->validate([
            'pix_transaction_id' => [
                'required',
                'string',
                'max:120',
            ],
        ]);

        try {
            $service->completePix(
                $id,
                $validated['pix_transaction_id']
            );

            return redirect()
                ->route('admin.redemptions.show', $id)
                ->with('success', 'Pagamento PIX registrado e resgate concluído.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
    /**
     * Cancela uma solicitação e devolve as relíquias.
     */
    public function cancel(
        int $id,
        RelicRedemptionService $service
    ) {
        try {
            $service->cancel($id);

            return redirect()
                ->route('admin.redemptions.show', $id)
                ->with('success', 'Solicitação cancelada e relíquias devolvidas.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
