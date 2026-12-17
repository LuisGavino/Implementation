<?php

namespace App\Services;

use App\Blog;
use App\Booking;
use App\Category;
use App\Destinations;
use App\Tag;
use App\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class DashboardService
{
    /**
     * Totals shown on the administrator dashboard.
     *
     * @return array{destinations: int, categories: int, tags: int, blogs: int, users: int}
     */
    public function getStats(): array
    {
        return [
            'destinations' => Destinations::count(),
            'categories' => Category::count(),
            'tags' => Tag::count(),
            'blogs' => Blog::count(),
            'users' => User::count(),
        ];
    }

    public function getRecentDestinations(int $limit = 5): Collection
    {
        return Destinations::latest()->take($limit)->get();
    }

    public function getRecentBlogs(int $limit = 5): Collection
    {
        return Blog::latest()->take($limit)->get();
    }

    /**
     * Revenue figures, taken from confirmed and completed bookings and dated
     * by when each booking was made.
     *
     * @return array{total: float, this_month: float, last_month: float, pending: float, average: float, paid_bookings: int}
     */
    public function getRevenueSummary(): array
    {
        $thisMonth = now()->startOfMonth();
        $lastMonth = $thisMonth->copy()->subMonth();

        $total = (float) Booking::earned()->sum('total_price');
        $count = Booking::earned()->count();

        return [
            'total' => $total,
            'this_month' => (float) Booking::earned()
                ->where('created_at', '>=', $thisMonth)
                ->sum('total_price'),
            'last_month' => (float) Booking::earned()
                ->where('created_at', '>=', $lastMonth)
                ->where('created_at', '<', $thisMonth)
                ->sum('total_price'),
            'pending' => (float) Booking::pending()->sum('total_price'),
            'average' => $count > 0 ? $total / $count : 0.0,
            'paid_bookings' => $count,
        ];
    }

    /**
     * Revenue per calendar month, oldest first, including months with none.
     * Grouped in PHP so it behaves the same on MySQL, PostgreSQL and SQLite.
     *
     * @return SupportCollection<int, array{label: string, total: float}>
     */
    public function getMonthlyRevenue(int $months = 12): SupportCollection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $totals = Booking::earned()
            ->where('created_at', '>=', $start)
            ->get(['total_price', 'created_at'])
            ->groupBy(fn (Booking $booking) => $booking->created_at->format('Y-m'))
            ->map(fn (Collection $bookings) => (float) $bookings->sum('total_price'));

        return collect(range(0, $months - 1))->map(function (int $offset) use ($start, $totals) {
            $month = $start->copy()->addMonths($offset);

            return [
                'label' => $month->format('M Y'),
                'total' => $totals->get($month->format('Y-m'), 0.0),
            ];
        });
    }

    /**
     * Number of bookings in each status (zero when there are none).
     *
     * @return array<string, int>
     */
    public function getBookingStatusCounts(): array
    {
        $counts = Booking::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(Booking::STATUSES)
            ->mapWithKeys(fn (string $status) => [$status => (int) $counts->get($status, 0)])
            ->all();
    }

    /**
     * Destinations that have earned the most. Trashed destinations are kept so
     * that past revenue is still attributed to them.
     */
    public function getTopDestinations(int $limit = 5): Collection
    {
        return Booking::earned()
            ->selectRaw('destination_id, COUNT(*) as bookings_count, SUM(total_price) as revenue')
            ->groupBy('destination_id')
            ->orderByDesc('revenue')
            ->take($limit)
            ->with(['destination' => fn ($query) => $query->withTrashed()])
            ->get();
    }

    public function getRecentBookings(int $limit = 5): Collection
    {
        return Booking::with(['user', 'destination' => fn ($query) => $query->withTrashed()])
            ->latest()
            ->take($limit)
            ->get();
    }
}
