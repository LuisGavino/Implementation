<?php

namespace App\Http\Controllers;

use App\Services\CartService;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService) {}

    public function getCart()
    {
        return view('cart');
    }

    public function removeItem($id)
    {
        $this->cartService->removeItem($id);

        // Check if cart is empty
        if ($this->cartService->isEmpty()) {
            return redirect('/')->with('message', 'Cart is now empty.');
        }

        return redirect()->back()->with('message', 'Item removed from cart successfully.');
    }

    public function clearCart()
    {
        $this->cartService->clear();

        return redirect('/')->with('message', 'Cart cleared successfully.');
    }
}
