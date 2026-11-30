<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\Shipping\ShippingRate;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingRateController extends Controller
{
    public function __invoke(Request $request, CartService $cart, ShippingService $shipping): JsonResponse
    {
        $data = $request->validate([
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
        ]);

        $summary = $cart->summary($request->user());

        if ($summary['items']->isEmpty()) {
            return response()->json([
                'message' => 'Keranjang masih kosong.',
                'rates' => [],
            ], 422);
        }

        $weight = $shipping->weightForItems($summary['items']);
        $rates = $shipping->rates($weight, $data['city'], $data['postal_code']);

        return response()->json([
            'weight_grams' => $weight,
            'rates' => array_map(fn (ShippingRate $rate): array => $rate->toArray(), $rates),
        ]);
    }
}
