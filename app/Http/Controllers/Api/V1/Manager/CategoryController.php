<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\StoreCategoryRequest;
use App\Http\Requests\Manager\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\Manager\CategoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Use Case: Manage Product Catalog (الفئات)
 */
class CategoryController extends ManagerController
{
    public function __construct(private readonly CategoryService $service)
    {
    }

    /** GET /api/v1/manager/categories */
    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(CategoryResource::collection($this->service->list($this->nursery($request))));
    }

    /** POST /api/v1/manager/categories */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->service->create($this->nursery($request), $request->validated('name'));

        return ApiResponse::created(new CategoryResource($category), 'Category created successfully.');
    }

    /** PUT /api/v1/manager/categories/{category} */
    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category = $this->service->update($category, $request->validated('name'));

        return ApiResponse::success(new CategoryResource($category), 'Category updated successfully.');
    }

    /** DELETE /api/v1/manager/categories/{category} */
    public function destroy(Category $category): JsonResponse
    {
        Gate::authorize('delete', $category);

        $this->service->delete($category);

        return ApiResponse::success(null, 'Category deleted successfully. Its products are now uncategorized.');
    }
}
