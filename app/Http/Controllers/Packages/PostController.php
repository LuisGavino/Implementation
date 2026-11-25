<?php

namespace App\Http\Controllers\Packages;

use App\Destinations;
use App\Http\Controllers\Controller;
use App\Services\CategoryService;
use App\Services\TagService;

class Postcontroller extends Controller
{
    public function __construct(
        protected CategoryService $categoryService,
        protected TagService $tagService
    ) {}

    public function show(Destinations $destination)
    {
        return view('desti.show')->with('destinations', $destination)
            ->with('categories', $this->categoryService->getAll())
            ->with('tags', $this->tagService->getAll());
    }
}
