<?php

namespace App\Services;

use App\Models\Image;
use App\Models\User;
use App\Repositories\ImageRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageService
{
    public function __construct(private readonly ImageRepository $imageRepository) {}

    public function listForUser(User $user): LengthAwarePaginator
    {
        return $this->imageRepository->paginateByUser($user->id);
    }

    public function store(User $user, UploadedFile $file): Image
    {
        $hash = hash_file('sha256', $file->getRealPath());
        $existing = $this->imageRepository->findByUserAndHash($user->id, $hash);

        if ($existing) {
            return $existing;
        }

        $path = $this->resolvePath($file, $hash);

        try {
            return $this->imageRepository->create([
                'user_id' => $user->id,
                'path' => $path,
                'hash' => $hash,
            ]);
        } catch (QueryException $exception) {
            $existing = $this->imageRepository->findByUserAndHash($user->id, $hash);

            if ($existing) {
                return $existing;
            }

            throw $exception;
        }
    }

    public function findForUser(User $user, int $imageId): Image
    {
        return $this->imageRepository->findForUser($user->id, $imageId);
    }

    public function response(Image $image): StreamedResponse
    {
        return Storage::disk('local')->response($image->path);
    }

    public function delete(Image $image): void
    {
        $path = $image->path;
        $this->imageRepository->delete($image);

        if (! $this->imageRepository->existsByPath($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function resolvePath(UploadedFile $file, string $hash): string
    {
        $existing = $this->imageRepository->findByHash($hash);

        if ($existing && Storage::disk('local')->exists($existing->path)) {
            return $existing->path;
        }

        return $this->storeFile($file, $hash);
    }

    private function storeFile(UploadedFile $file, string $hash): string
    {
        $optimized = $this->optimizeWithGd($file);

        if ($optimized !== null) {
            $path = "images/{$hash}.webp";
            Storage::disk('local')->put($path, $optimized);

            return $path;
        }

        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $path = "images/{$hash}.{$extension}";

        Storage::disk('local')->putFileAs('images', $file, "{$hash}.{$extension}");

        return $path;
    }

    private function optimizeWithGd(UploadedFile $file): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            return null;
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            return null;
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        $encoded = imagewebp($image, null, 80);
        $result = ob_get_clean();

        unset($image);

        if ($encoded === false || $result === false) {
            return null;
        }

        return $result;
    }
}
