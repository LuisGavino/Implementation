<?php

namespace Tests\Feature;

use App\Booking;
use App\Destinations;
use App\Services\DashboardService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-31 12:00:00');
    }

    private function booking(string $status, int $price, string $createdAt, array $extra = []): Booking
    {
        return Booking::factory()->create([
            'status' => $status,
            'total_price' => $price,
            'created_at' => $createdAt,
        ] + $extra);
    }

    public function test_revenue_counts_only_confirmed_and_completed_bookings(): void
    {
        $this->booking('confirmed', 1000, '2026-03-01 00:00:00');
        $this->booking('completed', 3000, '2026-02-28 23:59:59');
        $this->booking('pending', 500, '2026-03-10');
        $this->booking('cancelled', 9000, '2026-03-10');

        $revenue = app(DashboardService::class)->getRevenueSummary();

        $this->assertSame(4000.0, $revenue['total']);
        $this->assertSame(1000.0, $revenue['this_month']);
        $this->assertSame(3000.0, $revenue['last_month']);
        $this->assertSame(500.0, $revenue['pending']);
        $this->assertSame(2000.0, $revenue['average']);
        $this->assertSame(2, $revenue['paid_bookings']);
    }

    public function test_monthly_revenue_covers_twelve_months_including_empty_ones(): void
    {
        $this->booking('confirmed', 100, '2025-04-01 00:00:00');
        $this->booking('confirmed', 200, '2026-03-31 09:00:00');
        $this->booking('confirmed', 999, '2025-03-31 23:59:59'); // outside the window

        $months = app(DashboardService::class)->getMonthlyRevenue();

        $this->assertCount(12, $months);
        $this->assertSame(['label' => 'Apr 2025', 'total' => 100.0], $months->first());
        $this->assertSame(['label' => 'Mar 2026', 'total' => 200.0], $months->last());
        $this->assertSame(300.0, $months->sum('total'));
        $this->assertContains('Feb 2026', $months->pluck('label'));
    }

    public function test_status_counts_and_top_destinations(): void
    {
        $popular = Destinations::factory()->create(['title' => 'Popular Place']);
        $other = Destinations::factory()->create();

        $this->booking('confirmed', 5000, '2026-03-02', ['destination_id' => $popular->id]);
        $this->booking('completed', 100, '2026-03-02', ['destination_id' => $other->id]);
        $this->booking('pending', 8000, '2026-03-02', ['destination_id' => $other->id]);
        $popular->delete();

        $service = app(DashboardService::class);

        $this->assertSame(
            ['pending' => 1, 'confirmed' => 1, 'cancelled' => 0, 'completed' => 1],
            $service->getBookingStatusCounts()
        );

        $top = $service->getTopDestinations();
        $this->assertSame('Popular Place', $top->first()->destination->title);
        $this->assertEquals(5000, $top->first()->revenue);
    }

    public function test_dashboard_shows_total_revenue(): void
    {
        $this->booking('confirmed', 12500, '2026-03-02');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Total Revenue')
            ->assertSee('₱12,500.00');
    }

    public function test_dashboard_renders_with_no_bookings(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('₱0.00')
            ->assertSee('No bookings yet');
    }
}
