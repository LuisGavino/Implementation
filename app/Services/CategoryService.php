<?php

namespace App\Services;

use App\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    public function getAll(): Collection
    {
        return Category::all();
    }

    /**
     * All categories with their destination counts (REST API).
     */
    public function getAllWithDestinationCount(): Collection
    {
        return Category::withCount('destinations')->get();
    }

    public function loadDestinationCount(Category $category): Category
    {
        return $category->loadCount('destinations');
    }

    public function hasCategories(): bool
    {
        return Category::count() > 0;
    }

    public function create(string $name): Category
    {
        return Category::create(['name' => $name]);
    }

    public function update(Category $category, string $name): Category
    {
        $category->update(['name' => $name]);

        return $category;
    }

    /**
     * Business rule: a category linked to a destination cannot be deleted.
     */
    public function isInUse(Category $category): bool
    {
        return $category->destinations->count() > 0;
    }

    /**
     * @return bool False (and nothing deleted) when the category is in use.
     */
    public function delete(Category $category): bool
    {
        if ($this->isInUse($category)) {
            return false;
        }

        return (bool) $category->delete();
    }
}
