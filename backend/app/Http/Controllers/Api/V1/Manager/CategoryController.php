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

class CategoryController extends ManagerController
{
    public function __construct(private readonly CategoryService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(CategoryResource::collection($this->service->list($this->nursery($request))));
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->service->create($this->nursery($request), $request->validated('name'));

        return ApiResponse::created(new CategoryResource($category), 'Category created successfully.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category = $this->service->update($category, $request->validated('name'));

        return ApiResponse::success(new CategoryResource($category), 'Category updated successfully.');
    }

    public function destroy(Category $category): JsonResponse
    {
        Gate::authorize('delete', $category);

        $this->service->delete($category);

        return ApiResponse::success(null, 'Category deleted successfully. Its products are now uncategorized.');
    }
}
