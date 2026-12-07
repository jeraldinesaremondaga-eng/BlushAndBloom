<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function state(): JsonResponse
    {
        return response()->json($this->cart->state());
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $product = Product::query()->find((int) $request->input('product_id', 0));
        if ($product === null) {
            return $this->fail($request, 'That product is no longer available.');
        }

        $quantity = max(1, min(CartService::MAX_QTY, (int) $request->input('quantity', 1)));
        $this->cart->add((int) $product->id, $quantity);

        if ($request->expectsJson()) {
            return response()->json($this->cart->state() + ['added' => $product->name]);
        }

        return redirect()->back(fallback: route('shop.index'))
            ->with('flash', ['type' => 'success', 'message' => "{$product->name} is in your bag."]);
    }

    public function set(Request $request): JsonResponse|RedirectResponse
    {
        $product = Product::query()->find((int) $request->input('product_id', 0));
        if ($product === null) {
            return $this->fail($request, 'That product is no longer available.');
        }

        $this->cart->set((int) $product->id, (int) $request->input('quantity', 0));

        if ($request->expectsJson()) {
            return response()->json($this->cart->state());
        }

        return redirect()->back(fallback: route('checkout.show'));
    }

    private function fail(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['error' => $message], 404);
        }

        return redirect()->route('shop.index')
            ->with('flash', ['type' => 'danger', 'message' => $message]);
    }
}
