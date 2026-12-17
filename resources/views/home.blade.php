@extends('layouts.app')

@section('content')
<!-- Welcome Banner -->
<div class="admin-welcome">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2><i class="fas fa-hand-wave me-2"></i> Welcome back, {{ Auth::user()->name }}!</h2>
            <p>Manage your Lakbay Pilipinas platform from this dashboard</p>
        </div>
        <div class="col-md-4 text-md-end">
            <span class="date-badge">
                <i class="fas fa-calendar-day me-1"></i>
                {{ date('l, M j, Y') }}
            </span>
        </div>
    </div>
</div>

@php
    $money = fn ($amount) => \App\Support\Currency::format($amount);
    $peak = $monthlyRevenue->max('total');
    $change = $revenue['last_month'] > 0
        ? ($revenue['this_month'] - $revenue['last_month']) / $revenue['last_month'] * 100
        : null;
@endphp

<!-- Revenue Row -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-sm-6">
        <div class="admin-kpi admin-kpi-primary">
            <small>Total Revenue</small>
            <h3 data-testid="total-revenue">{{ $money($revenue['total']) }}</h3>
            <span>{{ number_format($revenue['paid_bookings']) }} confirmed or completed {{ Str::plural('booking', $revenue['paid_bookings']) }}</span>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="admin-kpi">
            <small>Revenue This Month</small>
            <h3>{{ $money($revenue['this_month']) }}</h3>
            <span>
                @if($change !== null)
                    {{ $change >= 0 ? '▲' : '▼' }} {{ number_format(abs($change), 1) }}% vs last month
                @else
                    No revenue last month
                @endif
            </span>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="admin-kpi">
            <small>Pending Value</small>
            <h3>{{ $money($revenue['pending']) }}</h3>
            <span>Awaiting confirmation, not counted as revenue</span>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="admin-kpi">
            <small>Average Booking Value</small>
            <h3>{{ $money($revenue['average']) }}</h3>
            <span>Per confirmed or completed booking</span>
        </div>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4 row-cols-2 row-cols-md-3 row-cols-xl-5">
    <div class="col">
        <div class="admin-stat-card">
            <div class="admin-stat-icon green"><i class="fas fa-map-marked-alt"></i></div>
            <div class="admin-stat-info">
                <h3>{{ $stats['destinations'] }}</h3>
                <small>Destinations</small>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat-card">
            <div class="admin-stat-icon green"><i class="fas fa-folder"></i></div>
            <div class="admin-stat-info">
                <h3>{{ $stats['categories'] }}</h3>
                <small>Categories</small>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat-card">
            <div class="admin-stat-icon amber"><i class="fas fa-hashtag"></i></div>
            <div class="admin-stat-info">
                <h3>{{ $stats['tags'] }}</h3>
                <small>Tags</small>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat-card">
            <div class="admin-stat-icon blue"><i class="fas fa-newspaper"></i></div>
            <div class="admin-stat-info">
                <h3>{{ $stats['blogs'] }}</h3>
                <small>Blog Posts</small>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat-card">
            <div class="admin-stat-icon rose"><i class="fas fa-users"></i></div>
            <div class="admin-stat-info">
                <h3>{{ $stats['users'] }}</h3>
                <small>Users</small>
            </div>
        </div>
    </div>
</div>

<!-- Revenue Chart and Booking Status -->
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5><i class="fas fa-chart-column"></i> Monthly Revenue (last 12 months)</h5>
                <small class="text-muted">Peak month: {{ $money($peak) }}</small>
            </div>
            <div class="admin-card-body">
                @if($peak > 0)
                    <div class="admin-chart">
                        @foreach($monthlyRevenue as $month)
                            <div class="admin-chart-col" tabindex="0" aria-label="{{ $month['label'] }}: {{ $money($month['total']) }}">
                                <span class="admin-chart-tip">{{ $month['label'] }}<br><strong>{{ $money($month['total']) }}</strong></span>
                                <div class="admin-chart-plot">
                                    <div class="admin-chart-bar" style="height: {{ round($month['total'] / $peak * 100, 2) }}%"></div>
                                </div>
                                <small>{{ Str::before($month['label'], ' ') }}</small>
                            </div>
                        @endforeach
                    </div>
                    <details class="mt-3">
                        <summary class="text-muted small">View as table</summary>
                        <table class="admin-table mt-2">
                            <thead><tr><th>Month</th><th class="text-end">Revenue</th></tr></thead>
                            <tbody>
                                @foreach($monthlyRevenue as $month)
                                    <tr><td>{{ $month['label'] }}</td><td class="text-end">{{ $money($month['total']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                @else
                    <div class="admin-empty">
                        <i class="fas fa-chart-column"></i>
                        <p>No revenue in the last 12 months</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5><i class="fas fa-suitcase-rolling"></i> Bookings by Status</h5>
                <a href="{{ route('admin.bookings.index') }}" class="btn-admin-sm btn-admin-edit">Manage</a>
            </div>
            <div class="admin-card-body">
                @foreach($bookingStatuses as $status => $count)
                    <a href="{{ route('admin.bookings.index', ['status' => $status]) }}" class="admin-recent-item text-decoration-none text-reset">
                        <h6>{{ ucfirst($status) }}</h6>
                        <strong>{{ number_format($count) }}</strong>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Recent Bookings and Top Destinations -->
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5><i class="fas fa-receipt"></i> Recent Bookings</h5>
                <a href="{{ route('admin.bookings.index') }}" class="btn-admin-sm btn-admin-edit">View All</a>
            </div>
            <div class="admin-card-body p-0">
                @if($recentBookings->isNotEmpty())
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr><th>Customer</th><th>Destination</th><th>Travel date</th><th>Status</th><th class="text-end">Total</th></tr>
                            </thead>
                            <tbody>
                                @foreach($recentBookings as $booking)
                                    <tr>
                                        <td>{{ $booking->user->name ?? 'Deleted user' }}</td>
                                        <td><a href="{{ route('bookings.show', $booking) }}">{{ Str::limit($booking->destination->title ?? 'Unavailable', 30) }}</a></td>
                                        <td>{{ $booking->travel_date->format('M j, Y') }}</td>
                                        <td>{{ ucfirst($booking->status) }}</td>
                                        <td class="text-end">{{ $booking->formatted_total_price }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="admin-empty">
                        <i class="fas fa-receipt"></i>
                        <p>No bookings yet</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5><i class="fas fa-trophy"></i> Top Destinations by Revenue</h5>
            </div>
            <div class="admin-card-body">
                @forelse($topDestinations as $row)
                    <div class="admin-recent-item">
                        <div>
                            <h6>{{ Str::limit($row->destination->title ?? 'Unavailable', 28) }}</h6>
                            <small>{{ $row->bookings_count }} {{ Str::plural('booking', $row->bookings_count) }}</small>
                        </div>
                        <strong>{{ $money($row->revenue) }}</strong>
                    </div>
                @empty
                    <div class="admin-empty">
                        <i class="fas fa-trophy"></i>
                        <p>No revenue yet</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row g-4">
    <!-- Quick Actions -->
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
            </div>
            <div class="admin-card-body d-grid gap-2">
                <a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}" class="admin-quick-btn">
                    <i class="fas fa-clipboard-check text-success"></i> Review Pending Bookings
                </a>
                <a href="{{ route('destinations.create') }}" class="admin-quick-btn">
                    <i class="fas fa-plus text-primary"></i> Add New Destination
                </a>
                <a href="{{ route('blog.create') }}" class="admin-quick-btn">
                    <i class="fas fa-pen-alt text-success"></i> Write Blog Post
                </a>
                <a href="{{ route('categories.create') }}" class="admin-quick-btn">
                    <i class="fas fa-folder-plus text-info"></i> New Category
                </a>
                <a href="{{ route('tags.create') }}" class="admin-quick-btn">
                    <i class="fas fa-tag text-warning"></i> Add Tag
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Destinations -->
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5><i class="fas fa-map-marker-alt"></i> Recent Destinations</h5>
                <a href="{{ route('destinations.index') }}" class="btn-admin-sm btn-admin-edit">View All</a>
            </div>
            <div class="admin-card-body">
                @if(count($recentDestinations) > 0)
                    @foreach($recentDestinations as $destination)
                    <div class="admin-recent-item">
                        <div>
                            <h6>{{ Str::limit($destination->title, 25) }}</h6>
                            <small>{{ $destination->created_at->diffForHumans() }}</small>
                        </div>
                        <a href="{{ route('destinations.show', $destination->id) }}" class="btn-admin-sm btn-admin-edit">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                    @endforeach
                @else
                    <div class="admin-empty">
                        <i class="fas fa-map"></i>
                        <p>No destinations yet</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Blog Posts -->
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5><i class="fas fa-newspaper"></i> Recent Blog Posts</h5>
                <a href="{{ route('blog.index') }}" class="btn-admin-sm btn-admin-edit">View All</a>
            </div>
            <div class="admin-card-body">
                @if(count($recentBlogs) > 0)
                    @foreach($recentBlogs as $blog)
                    <div class="admin-recent-item">
                        <div>
                            <h6>{{ Str::limit($blog->title, 25) }}</h6>
                            <small>{{ $blog->created_at->diffForHumans() }}</small>
                        </div>
                        <a href="{{ route('blog.show', $blog->id) }}" class="btn-admin-sm btn-admin-edit">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                    @endforeach
                @else
                    <div class="admin-empty">
                        <i class="fas fa-pen-alt"></i>
                        <p>No blog posts yet</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
