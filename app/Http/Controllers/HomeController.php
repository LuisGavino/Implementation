<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected DashboardService $dashboardService)
    {
        $this->middleware('auth');
    }

    /**
     * Post-login landing route (/home). It is available to any authenticated
     * user and simply sends each role to the right place:
     *   admin    -> administrator dashboard
     *   customer -> customer-facing site
     */
    public function index()
    {
        return auth()->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect('/');
    }

    /**
     * Show the administrator dashboard.
     * Protected by the 'role:admin' middleware in routes/web.php.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function dashboard()
    {
        $stats = $this->dashboardService->getStats();
        $recentDestinations = $this->dashboardService->getRecentDestinations(5);
        $recentBlogs = $this->dashboardService->getRecentBlogs(5);

        $revenue = $this->dashboardService->getRevenueSummary();
        $monthlyRevenue = $this->dashboardService->getMonthlyRevenue(12);
        $bookingStatuses = $this->dashboardService->getBookingStatusCounts();
        $topDestinations = $this->dashboardService->getTopDestinations(5);
        $recentBookings = $this->dashboardService->getRecentBookings(5);

        return view('home', compact(
            'stats',
            'recentDestinations',
            'recentBlogs',
            'revenue',
            'monthlyRevenue',
            'bookingStatuses',
            'topDestinations',
            'recentBookings',
        ));
    }
}
