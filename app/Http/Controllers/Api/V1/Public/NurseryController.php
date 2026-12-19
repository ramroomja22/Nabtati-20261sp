<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\BrowseNurseriesRequest;
use App\Http\Requests\Public\BrowseProductsRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\NurseryResource;
use App\Http\Resources\ProductResource;
use App\Services\Catalog\BrowseService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Use Case: Browse Nurseries (للجميع، بدون تسجيل دخول)
 */
class NurseryController extends Controller
{
    public function __construct(private readonly BrowseService $service)
    {
    }

    /** GET /api/v1/nurseries */
    public function index(BrowseNurseriesRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listNurseries($request->filters()), NurseryResource::class);
    }

    /** GET /api/v1/nurseries/{id} */
    public function show(int $nursery): JsonResponse
    {
        return ApiResponse::success(new NurseryResource($this->service->findNursery($nursery)));
    }

    /** GET /api/v1/nurseries/{id}/categories */
    public function categories(int $nursery): JsonResponse
    {
        $nursery = $this->service->findNursery($nursery);

        return ApiResponse::success(CategoryResource::collection($this->service->nurseryCategories($nursery)));
    }

    /** GET /api/v1/nurseries/{id}/products  (نفس فلاتر /products) */
    public function products(BrowseProductsRequest $request, int $nursery): JsonResponse
    {
        $nursery = $this->service->findNursery($nursery);

        $filters = ['nursery_id' => $nursery->id] + $request->filters();

        return ApiResponse::paginated($this->service->listProducts($filters), ProductResource::class);
    }
}
