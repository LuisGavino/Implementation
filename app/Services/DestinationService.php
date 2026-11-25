<?php

namespace App\Services;

use App\Destinations;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Business operations for destinations (tour packages).
 *
 * Image handling is delegated to the existing ImageService and keyword/filter
 * queries to the existing SearchService.
 */
class DestinationService
{
    public function __construct(
        protected ImageService $imageService,
        protected SearchService $searchService
    ) {}

    public function getAll(): Collection
    {
        return Destinations::all();
    }

    public function getTrashed(): Collection
    {
        return Destinations::onlyTrashed()->get();
    }

    public function getFirst(): ?Destinations
    {
        return Destinations::first();
    }

    /**
     * Minimal destination list used by the booking form drop-down.
     */
    public function getBookingOptions(): Collection
    {
        return Destinations::orderBy('title')->get(['id', 'title', 'pricing']);
    }

    /**
     * Find a destination including soft-deleted ones.
     */
    public function findWithTrashedOrFail(int|string $id): Destinations
    {
        return Destinations::withTrashed()->where('id', $id)->firstOrFail();
    }

    /**
     * Paginated list for the public home page, optionally searched by title.
     */
    public function paginateForHome(?string $search = null, int $perPage = 3): Paginator
    {
        $query = $search
            ? $this->searchService->byTitle($search)
            : Destinations::query();

        return $query->simplePaginate($perPage);
    }

    /**
     * Paginated list for the public packages page, with a formatted peso price
     * attached to each destination as `formatted_pricing`.
     */
    public function paginatePackages(int $perPage = 3): LengthAwarePaginator
    {
        $destinations = Destinations::paginate($perPage);

        $destinations->getCollection()->transform(function (Destinations $destination) {
            $destination->formatted_pricing = $this->formatPricing($destination->pricing);

            return $destination;
        });

        return $destinations;
    }

    /**
     * Convert a pricing string such as "₱90000" into "₱90,000".
     */
    public function formatPricing(?string $pricing): string
    {
        $numericPrice = (int) preg_replace('/[^\d]/', '', (string) $pricing);

        return '₱'.number_format($numericPrice);
    }

    /**
     * Filtered, sorted and paginated published destinations (REST API listing).
     */
    public function paginateFiltered(array $filters, int|string $perPage = 10): LengthAwarePaginator
    {
        return $this->searchService->getFiltered($filters)
            ->with(['category', 'tags'])
            ->published()
            ->paginate($perPage);
    }

    /**
     * Most recent published destinations (REST API "featured" endpoint).
     */
    public function getFeatured(int|string $limit = 6): Collection
    {
        return Destinations::published()
            ->recent($limit)
            ->with(['category', 'tags'])
            ->get();
    }

    /**
     * Load the relations needed by the detail API resource.
     */
    public function loadDetails(Destinations $destination): Destinations
    {
        return $destination->load(['category', 'tags', 'reviews.user']);
    }

    /**
     * Published destinations for the sitemap (id + updated_at only).
     */
    public function getPublishedForSitemap(): Collection
    {
        return Destinations::published()
            ->select('id', 'updated_at')
            ->get();
    }

    /**
     * Create a destination with its image and tags.
     *
     * The image is stored on the "public" disk. The record and tag links are
     * created in one transaction; if that fails the uploaded file is removed.
     *
     * @param  array  $data  Destination attributes (category_id already mapped)
     * @param  mixed  $tagIds  Tag id(s) to attach (not validated upstream, so kept untyped)
     */
    public function create(array $data, UploadedFile $image, mixed $tagIds = null): Destinations
    {
        $data['image'] = $this->imageService->upload($image, 'destinations', 'public');

        try {
            return DB::transaction(function () use ($data, $tagIds) {
                $destination = Destinations::create($data);

                if ($tagIds) {
                    $destination->tags()->attach($tagIds);
                }

                return $destination;
            });
        } catch (Throwable $e) {
            $this->imageService->delete($data['image'], 'public');

            throw $e;
        }
    }

    /**
     * Update a destination, optionally replacing its image and syncing tags.
     */
    public function update(Destinations $destination, array $data, ?UploadedFile $image = null, mixed $tagIds = null): Destinations
    {
        $oldImage = $destination->image;
        $newImage = null;

        if ($image) {
            $newImage = $this->imageService->upload($image, 'destinations');
            $data['image'] = $newImage;
        }

        try {
            DB::transaction(function () use ($destination, $data, $tagIds) {
                if ($tagIds) {
                    $destination->tags()->sync($tagIds);
                }

                $destination->update($data);
            });
        } catch (Throwable $e) {
            $this->imageService->delete($newImage);

            throw $e;
        }

        if ($newImage) {
            $this->imageService->delete($oldImage);
        }

        return $destination;
    }

    /**
     * Delete a destination: soft-delete first; permanently delete (and remove
     * the image) when it is already in the trash.
     *
     * @return bool True when the destination was permanently deleted.
     */
    public function delete(Destinations $destination): bool
    {
        if ($destination->trashed()) {
            $this->imageService->delete($destination->image);

            $destination->forceDelete();

            return true;
        }

        $destination->delete();

        return false;
    }

    public function restore(Destinations $destination): Destinations
    {
        $destination->restore();

        return $destination;
    }
}
