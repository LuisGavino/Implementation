<?php

namespace App\Http\Controllers\Api;

use App\Destinations;
use App\Http\Controllers\Controller;
use App\Http\Resources\DestinationCollection;
use App\Http\Resources\DestinationResource;
use App\Services\DestinationService;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DestinationApiController extends Controller
{
    public function __construct(
        protected SearchService $searchService,
        protected DestinationService $destinationService
    ) {}

    /**
     * List all destinations with filtering and pagination.
     */
    public function index(Request $request): DestinationCollection
    {
        $destinations = $this->destinationService->paginateFiltered([
            'category_id' => $request->input('category'),
            'tags' => $request->input('tags'),
            'search' => $request->input('search'),
            'sort_by' => $request->input('sort_by', 'published_at'),
            'sort_order' => $request->input('sort_order', 'desc'),
        ], $request->input('per_page', 10));

        return new DestinationCollection($destinations);
    }

    /**
     * Get a single destination with its details.
     */
    public function show(Destinations $destination): DestinationResource
    {
        $this->destinationService->loadDetails($destination);

        return new DestinationResource($destination);
    }

    /**
     * Get featured destinations.
     */
    public function featured(Request $request): JsonResponse
    {
        $destinations = $this->destinationService->getFeatured($request->input('limit', 6));

        return response()->json([
            'data' => DestinationResource::collection($destinations),
        ]);
    }

    /**
     * Search destinations.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2',
        ]);

        $destinations = $this->searchService->searchDestinations(
            $request->input('q'),
            $request->input('limit', 10)
        );

        return response()->json([
            'data' => DestinationResource::collection($destinations),
            'query' => $request->input('q'),
        ]);
    }
}
