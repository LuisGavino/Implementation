<?php

namespace App\Services;

use App\Destinations;
use App\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WishlistService
{
    public function paginateForUser(User $user, int $perPage = 12): LengthAwarePaginator
    {
        return $user->wishlistedDestinations()
            ->with('category')
            ->paginate($perPage);
    }

    /**
     * Add the destination if missing, remove it if present.
     *
     * @return bool True when it is now in the wishlist.
     */
    public function toggle(User $user, Destinations $destination): bool
    {
        return $user->toggleWishlist($destination);
    }

    /**
     * @return bool True when it was added, false when it was already wishlisted.
     */
    public function add(User $user, Destinations $destination): bool
    {
        if ($user->hasWishlisted($destination)) {
            return false;
        }

        $user->wishlist()->create(['destination_id' => $destination->id]);

        return true;
    }

    public function remove(User $user, Destinations $destination): void
    {
        $user->wishlist()
            ->where('destination_id', $destination->id)
            ->delete();
    }
}
