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
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Use Case: Manage Product Catalog
 */
class ProductService
{
    /** المنتج يُعتبر "كميته منخفضة" إذا كانت كميته 5 أو أقل */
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

    /**
     * إضافة منتج (مع تفاصيل البذور إن كان بذوراً) داخل Transaction واحدة
     */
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

    /**
     * حذف منتج:
     * - إذا ظهر في طلبات سابقة: لا يُحذف بل يُخفى (is_active = false) للحفاظ على سجل الطلبات.
     * - غير ذلك: يُحذف هو وصورته.
     *
     * @return bool true إذا حُذف، false إذا أُخفي
     */
    public function delete(Product $product): bool
    {
        $hasOrderHistory = $product->orderItems()->exists()
            || SpecialRequestItem::where('product_id', $product->id)->exists();

        if ($hasOrderHistory) {
            $product->update(['is_active' => false]);

            return false;
        }

        $imagePath = $product->image_path;
        $product->delete(); // تفاصيل البذور تُحذف معه تلقائياً (cascade)

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return true;
    }

    /**
     * رفع صورة جديدة للمنتج وحذف القديمة.
     * إذا فشل الحفظ في قاعدة البيانات نحذف الملف الجديد حتى لا يبقى ملف يتيم.
     */
    public function updateImage(Product $product, UploadedFile $image): Product
    {
        $newPath = $image->store('products', 'public');

        if ($newPath === false) {
            throw new HttpException(500, 'Could not store the image. Please try again.');
        }

        $oldPath = $product->image_path;

        try {
            $product->update(['image_path' => $newPath]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPath);
            Log::error('Failed to save product image', ['product_id' => $product->id, 'error' => $e->getMessage()]);

            throw $e;
        }

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $this->details($product->fresh());
    }

    /**
     * تعديل الكمية يدوياً مع قفل السطر (lockForUpdate)،
     * حتى لا يتعارض مع خصم مخزون طلب يُؤكَّد في نفس اللحظة.
     */
    public function adjustStock(Product $product, int $quantity, User $by, ?string $note = null): Product
    {
        DB::transaction(function () use ($product, $quantity, $by, $note) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = $locked->stock_quantity;

            $locked->update(['stock_quantity' => $quantity]);

            Log::channel('orders')->info('Stock adjusted manually', [
                'product_id' => $locked->id,
                'nursery_id' => $locked->nursery_id,
                'before' => $before,
                'after' => $quantity,
                'by_user_id' => $by->id,
                'note' => $note,
            ]);
        });

        return $this->details($product->fresh());
    }
}
