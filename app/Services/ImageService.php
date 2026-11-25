<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageService
{
    /**
     * Upload an image to storage.
     *
     * @param  string|null  $disk  Storage disk name; null uses the default disk.
     * @return string The stored path
     */
    public function upload(UploadedFile $file, string $directory, ?string $disk = null): string
    {
        return $disk === null
            ? $file->store($directory)
            : $file->store($directory, $disk);
    }

    /**
     * Delete an image from storage.
     *
     * @param  string|null  $disk  Storage disk name; null uses the default disk.
     */
    public function delete(?string $path, ?string $disk = null): bool
    {
        $storage = Storage::disk($disk);

        if ($path && $storage->exists($path)) {
            return $storage->delete($path);
        }

        return false;
    }

    /**
     * Replace an existing image with a new one.
     *
     * @param  string|null  $disk  Storage disk name; null uses the default disk.
     * @return string The new stored path
     */
    public function replace(UploadedFile $file, string $directory, ?string $oldPath, ?string $disk = null): string
    {
        $this->delete($oldPath, $disk);

        return $this->upload($file, $directory, $disk);
    }

    /**
     * Get the public URL for an image.
     */
    public function getUrl(?string $path): ?string
    {
        if ($path && Storage::exists($path)) {
            return Storage::url($path);
        }

        return null;
    }
}
