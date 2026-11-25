<?php

namespace App\Services;

use App\Tag;
use Illuminate\Database\Eloquent\Collection;

class TagService
{
    public function getAll(): Collection
    {
        return Tag::all();
    }

    public function create(string $name): Tag
    {
        return Tag::create(['name' => $name]);
    }

    public function update(Tag $tag, string $name): Tag
    {
        $tag->update(['name' => $name]);

        return $tag;
    }

    /**
     * Business rule: a tag associated with a destination cannot be deleted.
     */
    public function isInUse(Tag $tag): bool
    {
        return $tag->destinations->count() > 0;
    }

    /**
     * @return bool False (and nothing deleted) when the tag is in use.
     */
    public function delete(Tag $tag): bool
    {
        if ($this->isInUse($tag)) {
            return false;
        }

        return (bool) $tag->delete();
    }
}
