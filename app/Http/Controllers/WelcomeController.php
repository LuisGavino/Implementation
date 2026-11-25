<?php

namespace App\Http\Controllers;

use App\Services\BlogService;
use App\Services\CategoryService;
use App\Services\DestinationService;
use App\Services\TagService;

class WelcomeController extends Controller
{
    public function __construct(
        protected DestinationService $destinationService,
        protected BlogService $blogService,
        protected CategoryService $categoryService,
        protected TagService $tagService
    ) {}

    public function index()
    {
        $destinations = $this->destinationService->paginateForHome(request()->query('search'));

        return view('welcome')
            ->with('destinations', $destinations)
            ->with('categories', $this->categoryService->getAll())
            ->with('tags', $this->tagService->getAll());
    }

    public function about()
    {
        return view('about');
    }

    public function packages()
    {
        // Destinations with their pricing formatted (e.g. "₱90000" -> "₱90,000")
        $destinations = $this->destinationService->paginatePackages(3);

        return view('packages')
            ->with('destinations', $destinations)
            ->with('categories', $this->categoryService->getAll())
            ->with('tags', $this->tagService->getAll());
    }

    public function blog()
    {
        return view('blog')
            ->with('blogs', $this->blogService->paginate(2))
            ->with('tags', $this->tagService->getAll())
            ->with('categories', $this->categoryService->getAll());
    }

    public function contact()
    {
        return view('contact')
            ->with('categories', $this->categoryService->getAll())
            ->with('tags', $this->tagService->getAll());
    }

    public function Bali()
    {
        return view('Bali')
            ->with('destinations', $this->destinationService->getAll())
            ->with('tags', $this->tagService->getAll())
            ->with('categories', $this->categoryService->getAll());
    }

    public function cart()
    {
        return view('cart')
            ->with('destinations', $this->destinationService->getFirst())
            ->with('tags', $this->tagService->getAll())
            ->with('categories', $this->categoryService->getAll());
    }

    public function checkout()
    {
        return view('checkout')
            ->with('destinations', $this->destinationService->getFirst());
    }

    public function stripe()
    {
        return view('stripe')
            ->with('destinations', $this->destinationService->getFirst());
    }
}
