<?php

namespace App\Http\Controllers;

use App\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Administrator booking management (all customers' bookings).
 * Routes are wrapped in 'role:admin'; BookingPolicy is a second layer.
 */
class AdminBookingController extends Controller
{
    public function __construct(protected BookingService $bookingService) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Booking::class);

        $status = $request->query('status');

        $bookings = $this->bookingService->paginateForAdmin($status);

        return view('admin.bookings.index', compact('bookings', 'status'));
    }

    public function update(Request $request, Booking $booking)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Booking::STATUSES)],
        ]);

        $this->bookingService->updateStatus($booking, $validated['status']);

        session()->flash('success', 'Booking status updated');

        return redirect()->back();
    }

    public function destroy(Booking $booking)
    {
        $this->authorize('delete', $booking);

        $this->bookingService->delete($booking);

        session()->flash('success', 'Booking deleted');

        return redirect()->back();
    }
}
