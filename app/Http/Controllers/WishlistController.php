<?php

namespace App\Http\Controllers;

use App\Destinations;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __construct(protected WishlistService $wishlistService)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $wishlisted = $this->wishlistService->paginateForUser(auth()->user());

        return view('wishlist.index', compact('wishlisted'));
    }

    public function toggle(Request $request, Destinations $destination): JsonResponse
    {
        $isWishlisted = $this->wishlistService->toggle(auth()->user(), $destination);

        return response()->json([
            'wishlisted' => $isWishlisted,
            'message' => $isWishlisted ? 'Added to wishlist' : 'Removed from wishlist',
        ]);
    }

    public function store(Destinations $destination)
    {
        if ($this->wishlistService->add(auth()->user(), $destination)) {
            session()->flash('success', 'Added to wishlist');
        }

        return redirect()->back();
    }

    public function destroy(Destinations $destination)
    {
        $this->wishlistService->remove(auth()->user(), $destination);

        session()->flash('success', 'Removed from wishlist');

        return redirect()->back();
    }
}
