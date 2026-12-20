<?php

namespace App\Services\Manager;

use App\Enums\ProductType;
use App\Models\Nursery;
use App\Models\Product;
use App\Models\SpecialRequestItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    public const LOW_STOCK_THRESHOLD = 5;

    private const RELATIONS = ['category', 'plantType', 'soilType', 'seedDetail'];

    public function list(Nursery $nursery, array $filters): LengthAwarePaginator
    {
        return $nursery->products()
            ->with(self::RELATIONS)
            ->when($filters['search'], fn ($q, string $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($filters['product_type'], fn ($q, string $type) => $q->where('product_type', $type))
            ->when($filters['category_id'], fn ($q, $categoryId) => $q->where('category_id', $categoryId))
            ->when($filters['is_active'] !== null, fn ($q) => $q->where('is_active', $filters['is_active']))
            ->when($filters['low_stock'], fn ($q) => $q->where('stock_quantity', '<=', self::LOW_STOCK_THRESHOLD))
            ->latest('id')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function details(Product $product): Product
    {
        return $product->load(self::RELATIONS);
    }

    public function create(Nursery $nursery, array $data): Product
    {
        $product = DB::transaction(function () use ($nursery, $data) {
            $seedDetails = Arr::pull($data, 'seed_details');

            $product = $nursery->products()->create($data);

            if ($product->product_type === ProductType::Seeds && $seedDetails) {
                $product->seedDetail()->create($seedDetails);
            }

            return $product;
        });

        return $this->details($product->fresh());
    }

    public function update(Product $product, array $data): Product
    {
        DB::transaction(function () use ($product, $data) {
            $seedDetails = Arr::pull($data, 'seed_details');

            $product->update($data);

            if ($product->product_type === ProductType::Seeds && $seedDetails) {
                $product->seedDetail()->updateOrCreate([], $seedDetails);
            }
        });

        return $this->details($product->fresh());
    }

    public function delete(Product $product): bool
    {
        $hasOrderHistory = $product->orderItems()->exists()
            || SpecialRequestItem::where('product_id', $product->id)->exists();

        if ($hasOrderHistory) {
            $product->update(['is_active' => false]);

            return false;
        }

        $imagePath = $product->image_path;
        $product->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return true;
    }

    public function updateImage(Product $product, UploadedFile $image): Product
    {
        $oldPath = $product->image_path;

        $product->update(['image_path' => $image->store('products', 'public')]);

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $this->details($product->fresh());
    }

    public function adjustStock(Product $product, int $quantity, User $by, ?string $note = null): Product
    {
        $before = $product->stock_quantity;

        $product->update(['stock_quantity' => $quantity]);

        Log::info('Stock adjusted manually', [
            'product_id' => $product->id,
            'before' => $before,
            'after' => $quantity,
            'by_user_id' => $by->id,
            'note' => $note,
        ]);

        return $this->details($product->fresh());
    }
}
