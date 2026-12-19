<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\ListProductsRequest;
use App\Http\Requests\Manager\StoreProductRequest;
use App\Http\Requests\Manager\UpdateProductRequest;
use App\Http\Requests\Manager\UpdateStockRequest;
use App\Http\Requests\Manager\UploadProductImageRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Manager\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Use Case: Manage Product Catalog (المنتجات)
 */
class ProductController extends ManagerController
{
    public function __construct(private readonly ProductService $service)
    {
    }

    /** GET /api/v1/manager/products */
    public function index(ListProductsRequest $request): JsonResponse
    {
        $products = $this->service->list($this->nursery($request), $request->filters());

        return ApiResponse::paginated($products, ProductResource::class);
    }

    /** POST /api/v1/manager/products */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->service->create($this->nursery($request), $request->validated());

        return ApiResponse::created(new ProductResource($product), 'Product created successfully.');
    }

    /** GET /api/v1/manager/products/{product} */
    public function show(Product $product): JsonResponse
    {
        Gate::authorize('view', $product);

        return ApiResponse::success(new ProductResource($this->service->details($product)));
    }

    /** PUT /api/v1/manager/products/{product} */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product = $this->service->update($product, $request->validated());

        return ApiResponse::success(new ProductResource($product), 'Product updated successfully.');
    }

    /** DELETE /api/v1/manager/products/{product} */
    public function destroy(Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);

        $deleted = $this->service->delete($product);

        return ApiResponse::success(
            ['deleted' => $deleted, 'hidden' => ! $deleted],
            $deleted
                ? 'Product deleted successfully.'
                : 'This product appears in previous orders, so it was hidden from the store instead of being deleted.'
        );
    }

    /** POST /api/v1/manager/products/{product}/image  (form-data: image) */
    public function uploadImage(UploadProductImageRequest $request, Product $product): JsonResponse
    {
        $product = $this->service->updateImage($product, $request->file('image'));

        return ApiResponse::success(new ProductResource($product), 'Product image uploaded successfully.');
    }

    /** PATCH /api/v1/manager/products/{product}/stock */
    public function updateStock(UpdateStockRequest $request, Product $product): JsonResponse
    {
        $product = $this->service->adjustStock(
            $product,
            (int) $request->validated('stock_quantity'),
            $request->user(),
            $request->validated('note'),
        );

        return ApiResponse::success(new ProductResource($product), 'Stock updated successfully.');
    }
}
