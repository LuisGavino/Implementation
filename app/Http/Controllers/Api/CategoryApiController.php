<?php

namespace App\Http\Controllers\Api;

use App\Category;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;

class CategoryApiController extends Controller
{
    public function __construct(protected CategoryService $categoryService) {}

    /**
     * List all categories.
     */
    public function index(): JsonResponse
    {
        $categories = $this->categoryService->getAllWithDestinationCount();

        return response()->json([
            'data' => CategoryResource::collection($categories),
        ]);
    }

    /**
     * Get a single category with its destinations.
     */
    public function show(Category $category): JsonResponse
    {
        $this->categoryService->loadDestinationCount($category);

        return response()->json([
            'data' => new CategoryResource($category),
        ]);
    }
}
