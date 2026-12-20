<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\BrowseProductsRequest;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Services\Catalog\BrowseService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Use Cases: Browse Products + Search Products (للجميع، بدون تسجيل دخول)
 */
class ProductController extends Controller
{
    public function __construct(private readonly BrowseService $service)
    {
    }

    /** GET /api/v1/products */
    public function index(BrowseProductsRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listProducts($request->filters()), ProductResource::class);
    }

    /** GET /api/v1/products/{id} */
    public function show(int $product): JsonResponse
    {
        return ApiResponse::success(new ProductDetailResource($this->service->findProduct($product)));
    }
}
