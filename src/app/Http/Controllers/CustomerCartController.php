<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;

class CustomerCartController extends Controller
{
    public function increase(Product $product): JsonResponse
    {
        $product->loadMissing('outlet');

        abort_unless(
            $product->is_active && $product->outlet?->is_active,
            404
        );

        $selectedOutlets = session()->get('customer_selected_tenants', []);

        abort_unless(
            in_array($product->outlet_id, $selectedOutlets, true),
            403
        );

        $cart = session()->get('customer_cart', []);

        $outletId = $product->outlet_id;
        $productId = $product->id;

        if (! isset($cart[$outletId])) {
            $cart[$outletId] = [
                'outlet_id' => $outletId,
                'outlet_name' => $product->outlet->name,
                'tenant_id' => $product->outlet->tenant_id,
                'tenant_name' => $product->outlet->name,
                'items' => [],
            ];
        }

        if (! isset($cart[$outletId]['items'][$productId])) {
            $cart[$outletId]['items'][$productId] = [
                'product_id' => $productId,
                'product_name' => $product->name,
                'product_code' => $product->code,
                'unit_price' => (float) $product->price,
                'image' => $product->image,
                'quantity' => 0,
            ];
        }

        $cart[$outletId]['items'][$productId]['quantity']++;

        session()->put('customer_cart', $cart);

        return response()->json([
            'success' => true,
            'quantity' => $cart[$outletId]['items'][$productId]['quantity'],
        ]);
    }

    public function decrease(Product $product): JsonResponse
    {
        $cart = session()->get('customer_cart', []);

        $outletId = $product->outlet_id;
        $productId = $product->id;

        if (isset($cart[$outletId]['items'][$productId])) {
            $cart[$outletId]['items'][$productId]['quantity']--;

            if ($cart[$outletId]['items'][$productId]['quantity'] <= 0) {
                unset($cart[$outletId]['items'][$productId]);
            }

            if (empty($cart[$outletId]['items'])) {
                unset($cart[$outletId]);
            }
        }

        session()->put('customer_cart', $cart);

        return response()->json([
            'success' => true,
            'quantity' => $cart[$outletId]['items'][$productId]['quantity'] ?? 0,
        ]);
    }

    public function remove(string $productId): JsonResponse
    {
        $cart = session()->get('customer_cart', []);

        foreach ($cart as $outletId => &$outletCart) {
            if (isset($outletCart['items'][$productId])) {
                unset($outletCart['items'][$productId]);

                if (empty($outletCart['items'])) {
                    unset($cart[$outletId]);
                }

                break;
            }
        }

        unset($outletCart);

        session()->put('customer_cart', $cart);

        return response()->json([
            'success' => true,
        ]);
    }
}
