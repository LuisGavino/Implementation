<?php

namespace App\Http\Controllers;

use App\Destinations;
use App\Review;
use App\Services\ReviewService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(protected ReviewService $reviewService)
    {
        $this->middleware('auth');
    }

    public function store(Request $request, Destinations $destination)
    {
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        [, $created] = $this->reviewService->submit($request->user(), $destination, $validated);

        session()->flash('success', $created ? 'Review submitted successfully' : 'Review updated successfully');

        return redirect()->back();
    }

    public function destroy(Review $review)
    {
        if ($review->user_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            abort(403);
        }

        $this->reviewService->delete($review);

        session()->flash('success', 'Review deleted successfully');

        return redirect()->back();
    }
}
