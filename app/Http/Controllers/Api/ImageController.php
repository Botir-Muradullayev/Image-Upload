<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Image\StoreImageRequest;
use App\Http\Resources\ImageResource;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageController extends Controller
{
    public function __construct(private readonly ImageService $imageService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $images = $this->imageService->listForUser($request->user());

        return ImageResource::collection($images);
    }

    public function store(StoreImageRequest $request): JsonResponse
    {
        $image = $this->imageService->store($request->user(), $request->file('image'));

        return (new ImageResource($image))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $image): StreamedResponse
    {
        $image = $this->imageService->findForUser($request->user(), $image);

        return $this->imageService->response($image);
    }

    public function destroy(Request $request, int $image): JsonResponse
    {
        $image = $this->imageService->findForUser($request->user(), $image);

        $this->imageService->delete($image);

        return response()->json(['message' => 'Image deleted']);
    }
}
