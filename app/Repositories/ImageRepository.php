<?php

namespace App\Repositories;

use App\Models\Image;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ImageRepository
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Image
    {
        return Image::query()->create($data);
    }

    public function paginateByUser(int $userId): LengthAwarePaginator
    {
        return Image::query()->where('user_id', $userId)->latest()->paginate();
    }

    public function findForUser(int $userId, int $imageId): Image
    {
        return Image::query()->where('user_id', $userId)->findOrFail($imageId);
    }

    public function findByUserAndHash(int $userId, string $hash): ?Image
    {
        return Image::query()->where('user_id', $userId)->where('hash', $hash)->first();
    }

    public function findByHash(string $hash): ?Image
    {
        return Image::query()->where('hash', $hash)->first();
    }

    public function existsByPath(string $path): bool
    {
        return Image::query()->where('path', $path)->exists();
    }

    public function delete(Image $image): void
    {
        $image->delete();
    }
}
