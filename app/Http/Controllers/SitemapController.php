<?php

namespace App\Http\Controllers;

use App\Services\BlogService;
use App\Services\DestinationService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __construct(
        protected DestinationService $destinationService,
        protected BlogService $blogService
    ) {}

    public function index(): Response
    {
        $content = view('sitemap', [
            'destinations' => $this->destinationService->getPublishedForSitemap(),
            'blogs' => $this->blogService->getPublishedForSitemap(),
        ])->render();

        return response($content, 200)
            ->header('Content-Type', 'text/xml');
    }
}
