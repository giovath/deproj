<?php

namespace App\Http\Controllers;

use App\Models\CatalogProduct;
use App\Services\CaptainService;
use App\Services\RelicRedemptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class RelicRedemptionController extends Controller
{
    public function store(
        Request $request,
        CaptainService $captainService,
        RelicRedemptionService $redemptionService
    ) {
        if (!Auth::check()) {
            return redirect()
                ->route('auth.tiktok.redirect')
                ->with('error', 'Entre com sua conta TikTok para resgatar produtos.');
        }

        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $product = CatalogProduct::findOrFail(
            (int) $validated['product_id']
        );

        $rules = [
            'idempotency_key' => [
                'required',
                'uuid',
            ],

            'recipient_name' => [
                'required',
                'string',
                'max:150',
            ],

            'recipient_phone' => [
                'nullable',
                'required_if:contact_preference,whatsapp,phone',
                'string',
                'max:40',
            ],

            'recipient_email' => [
                'nullable',
                'required_if:contact_preference,email',
                'email',
                'max:254',
            ],

            'contact_preference' => [
                'required',
                'string',
                'in:whatsapp,phone,email',
            ],
        ];

        if ($product->delivery_type === 'digital') {
            // Gift Cards digitais precisam de um e-mail de entrega.
            $rules['recipient_email'] = [
                'required',
                'email',
                'max:254',
            ];
        } elseif ($product->delivery_type === 'pix') {
            $rules = array_merge($rules, [
                'pix_key_type' => [
                    'required',
                    'string',
                    'in:cpf,cnpj,email,phone,random',
                ],

                'pix_key' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'pix_key_ownership' => [
                    'accepted',
                ],
            ]);
        } elseif ($product->delivery_type === 'physical') {
            $rules = array_merge($rules, [
                'country_code' => [
                    'required',
                    'string',
                    'regex:/^[A-Za-z]{2}$/',
                ],

                'postal_code' => [
                    'nullable',
                    'string',
                    'max:30',
                ],

                'region' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'city' => [
                    'required',
                    'string',
                    'max:120',
                ],

                'locality' => [
                    'nullable',
                    'string',
                    'max:120',
                ],

                'address_line1' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'address_line2' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'delivery_instructions' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]);
        } else {
            abort(422, 'Tipo de entrega inválido.');
        }

        $validated = array_merge(
            $validated,
            $request->validate($rules)
        );

        if (isset($validated['pix_key'])) {
            $validated['pix_key'] = trim($validated['pix_key']);
        }

        if (isset($validated['recipient_email'])) {
            $validated['recipient_email'] = trim(
                $validated['recipient_email']
            );
        }

        $captain = $captainService->getOrCreate();

        try {
            $redemption = $redemptionService->create(
                $captain,
                (int) $validated['product_id'],
                $validated
            );
        } catch (RuntimeException $exception) {
            return redirect('/porto')
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect('/porto')
            ->with(
                'success',
                'Solicitação de resgate registrada ou já processada! Acompanhe o andamento pelo seu Porto.'
            );
    }
}
