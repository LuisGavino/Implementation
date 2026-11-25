<?php

namespace App\Services;

use App\Destinations;
use App\Review;
use App\User;

class ReviewService
{
    /**
     * Create the user's review of a destination, or update it if one already
     * exists (one review per user per destination).
     *
     * @param  array  $data  Validated input: rating, comment (optional)
     * @return array{0: Review, 1: bool} The review and whether it was newly created.
     */
    public function submit(User $user, Destinations $destination, array $data): array
    {
        $existing = Review::where('user_id', $user->id)
            ->where('destination_id', $destination->id)
            ->first();

        if ($existing) {
            $existing->update($data);

            return [$existing, false];
        }

        $review = Review::create([
            'user_id' => $user->id,
            'destination_id' => $destination->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return [$review, true];
    }

    public function delete(Review $review): void
    {
        $review->delete();
    }
}
