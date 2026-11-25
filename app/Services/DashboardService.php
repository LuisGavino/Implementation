<?php

namespace App\Services;

use App\Blog;
use App\Category;
use App\Destinations;
use App\Tag;
use App\User;
use Illuminate\Database\Eloquent\Collection;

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
}
