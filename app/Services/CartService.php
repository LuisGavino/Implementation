<?php

namespace App\Services;

use App\Cart;

class CartService
{
    /**
     * Remove a cart item if it exists (missing items are ignored).
     */
    public function removeItem(int|string $id): void
    {
        $cart = Cart::find($id);

        if ($cart) {
            $cart->delete();
        }
    }

    public function isEmpty(): bool
    {
        return Cart::count() === 0;
    }

    public function clear(): void
    {
        Cart::truncate();
    }
}
