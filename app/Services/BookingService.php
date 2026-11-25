<?php

namespace App\Services;

use App\Booking;
use App\Destinations;
use App\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Booking operations for customers and administrators.
 *
 * Authorization (BookingPolicy) and validation stay in the controllers; this
 * class only holds the data access and business rules.
 */
class BookingService
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The given customer's bookings, newest first (scoped through the relation).
     */
    public function paginateForUser(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return $user->bookings()
            ->with('destination')
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Create a booking. Owner, status and price are decided here (server side),
     * never by the submitted form: total = destination numeric price x guests.
     *
     * @param  array  $data  Validated input: destination_id, travel_date, guests, notes
     */
    public function createForUser(User $user, array $data): Booking
    {
        $destination = Destinations::findOrFail($data['destination_id']);

        return $user->bookings()->create([
            'destination_id' => $destination->id,
            'travel_date' => $data['travel_date'],
            'guests' => $data['guests'],
            'total_price' => $this->calculateTotalPrice($destination, (int) $data['guests']),
            'status' => self::STATUS_PENDING,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function calculateTotalPrice(Destinations $destination, int $guests): int
    {
        return $destination->price * $guests;
    }

    public function loadDetails(Booking $booking): Booking
    {
        return $booking->load('destination', 'user');
    }

    public function cancel(Booking $booking): Booking
    {
        $booking->update(['status' => self::STATUS_CANCELLED]);

        return $booking;
    }

    /**
     * All customers' bookings for the admin list, optionally filtered by status.
     * Unknown statuses are ignored.
     */
    public function paginateForAdmin(mixed $status = null, int $perPage = 15): LengthAwarePaginator
    {
        return Booking::with(['user', 'destination'])
            ->when(in_array($status, Booking::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function updateStatus(Booking $booking, string $status): Booking
    {
        $booking->update(['status' => $status]);

        return $booking;
    }

    public function delete(Booking $booking): void
    {
        $booking->delete();
    }
}
