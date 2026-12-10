<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product\ProductVariant;
use App\Services\CartService;
use App\Support\GuestCart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, CartService $cart)
    {
        $this->ensureNotAdmin($request);

        $summary = $this->summary($request, $cart);

        return view('storefront.cart.index', [
            'items' => $summary['items'],
            'subtotal' => $summary['subtotal'],
            'count' => $summary['count'],
        ]);
    }

    public function store(Request $request, CartService $cart)
    {
        $this->ensureNotAdmin($request);

        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $variant = ProductVariant::findOrFail($data['variant_id']);
        $user = $request->user();

        if ($user) {
            $cart->add($user, $variant, (int) $data['qty']);
        } else {
            $cart->addGuest(GuestCart::id($request), $variant, (int) $data['qty']);
        }

        return back()->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, CartService $cart, CartItem $cartItem)
    {
        $this->ensureNotAdmin($request);

        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        if ($user) {
            $cart->update($user, $cartItem, (int) $data['qty']);
        } else {
            $cart->updateGuest(GuestCart::id($request), $cartItem, (int) $data['qty']);
        }

        return back()->with('status', 'Jumlah diperbarui.');
    }

    public function destroy(Request $request, CartService $cart, CartItem $cartItem)
    {
        $this->ensureNotAdmin($request);

        $user = $request->user();

        if ($user) {
            $cart->remove($user, $cartItem);
        } else {
            $cart->removeGuest(GuestCart::id($request), $cartItem);
        }

        return back()->with('status', 'Item dihapus.');
    }

    public function clear(Request $request, CartService $cart)
    {
        $this->ensureNotAdmin($request);

        $user = $request->user();

        if ($user) {
            $cart->clear($user);
        } else {
            $cart->clearGuest(GuestCart::id($request));
        }

        return redirect()->route('cart.index')->with('status', 'Keranjang dikosongkan.');
    }

    /**
     * @return array{items:mixed,subtotal:int,count:int}
     */
    private function summary(Request $request, CartService $cart): array
    {
        $user = $request->user();

        return $user
            ? $cart->summary($user)
            : $cart->guestSummary(GuestCart::id($request));
    }

    private function ensureNotAdmin(Request $request): void
    {
        abort_if($request->user()?->isAdmin(), 403);
    }
}
