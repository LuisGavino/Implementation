<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use App\Services\DestinationService;
use Illuminate\Http\Request;
use Stripe\Stripe;

class CheckoutController extends Controller
{
    public function createForm(Request $request)
    {
        return view('checkout');
    }

    /**
     * Finish checkout without collecting or charging any payment. The tour on
     * the checkout page is saved as a confirmed booking so it counts as revenue.
     */
    public function complete(Request $request, BookingService $bookings, DestinationService $destinations)
    {
        $booking = $bookings->createForUser($request->user(), [
            'destination_id' => $destinations->getFirst()->id,
            // The checkout page asks for neither, so these are defaults.
            'travel_date' => now()->addWeek()->toDateString(),
            'guests' => 1,
            'notes' => 'Checkout without payment',
        ]);

        $bookings->updateStatus($booking, 'confirmed');

        return redirect()->route('packages')
            ->with('success', 'Checkout complete. No payment was taken.');
    }

    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'phone' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:10',
            'email' => 'required|email|max:255',
        ]);

        // Store checkout information
        // For now, redirect back with success message
        // TODO: Implement full payment processing with Stripe

        session()->flash('success', 'Checkout information received successfully');

        return redirect()->back();
    }
}
