<?php

namespace App\Services;

use App\Blog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Business operations for blog posts. Image handling is delegated to the
 * existing ImageService.
 */
class BlogService
{
    public function __construct(protected ImageService $imageService) {}

    public function getAll(): Collection
    {
        return Blog::all();
    }

    public function paginate(int $perPage = 2): LengthAwarePaginator
    {
        return Blog::paginate($perPage);
    }

    /**
     * Published blog posts for the sitemap (id + updated_at only).
     */
    public function getPublishedForSitemap(): Collection
    {
        return Blog::published()
            ->select('id', 'updated_at')
            ->get();
    }

    /**
     * Create a blog post; its image is stored on the "public" disk.
     */
    public function create(array $data, UploadedFile $image): Blog
    {
        $data['image'] = $this->imageService->upload($image, 'blogs', 'public');

        try {
            return Blog::create($data);
        } catch (Throwable $e) {
            $this->imageService->delete($data['image'], 'public');

            throw $e;
        }
    }

    /**
     * Update a blog post, optionally replacing its image.
     */
    public function update(Blog $blog, array $data, ?UploadedFile $image = null): Blog
    {
        $oldImage = $blog->image;
        $newImage = null;

        if ($image) {
            $newImage = $this->imageService->upload($image, 'blogs');
            $data['image'] = $newImage;
        }

        try {
            $blog->update($data);
        } catch (Throwable $e) {
            $this->imageService->delete($newImage);

            throw $e;
        }

        if ($newImage) {
            $this->imageService->delete($oldImage);
        }

        return $blog;
    }
}
