<?php

namespace App\Services\Inventory;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Module: Sales & Inventory
 * كل تغيير في المخزون بسبب الطلبات يمر من هنا.
 *
 * الحماية من البيع المتزامن:
 * - تُقفل أسطر المنتجات بـ lockForUpdate داخل Transaction، فإذا حاول طلبان خصم نفس المنتج
 *   في نفس اللحظة، ينتظر الثاني حتى ينتهي الأول، ثم يرى الكمية الجديدة.
 * - الأسطر تُقفل دائماً بنفس الترتيب (حسب id) لتجنب الـ deadlock.
 */
class InventoryService
{
    /**
     * خصم كميات الطلب من المخزون (عند تأكيد الدفع).
     * يجب أن تُستدعى داخل DB::transaction.
     */
    public function deductForOrder(Order $order, User $by): void
    {
        $this->ensureInsideTransaction();

        $items = $order->items()->get();

        $products = Product::query()
            ->whereIn('id', $items->pluck('product_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // 1) التحقق من كل المنتجات أولاً، قبل خصم أي شيء
        $shortages = [];
        foreach ($items as $item) {
            $product = $products->get($item->product_id);

            if (! $product || $product->stock_quantity < $item->quantity) {
                $shortages[] = sprintf(
                    '"%s" (requested %d, available %d)',
                    $product?->name ?? "#{$item->product_id}",
                    $item->quantity,
                    $product?->stock_quantity ?? 0,
                );
            }
        }

        if ($shortages !== []) {
            throw new ConflictHttpException(
                'Not enough stock to confirm this order: '.implode(', ', $shortages).'. You can reject the order instead.'
            );
        }

        // 2) الخصم الفعلي (تحديث ذري: stock_quantity = stock_quantity - الكمية)
        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            $before = $product->stock_quantity;

            $product->decrement('stock_quantity', $item->quantity);

            Log::channel('payments')->info('Stock deducted for order', [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item->quantity,
                'before' => $before,
                'after' => $before - $item->quantity,
                'by_user_id' => $by->id,
            ]);
        }
    }

    /**
     * إرجاع كميات الطلب للمخزون (عند إلغاء طلب بعد خصم مخزونه - الخطوة 11).
     * يجب أن تُستدعى داخل DB::transaction.
     */
    public function restockForOrder(Order $order, User $by): void
    {
        $this->ensureInsideTransaction();

        $items = $order->items()->get();

        $products = Product::query()
            ->whereIn('id', $items->pluck('product_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $product = $products->get($item->product_id);

            if (! $product) {
                continue;
            }

            $before = $product->stock_quantity;
            $product->increment('stock_quantity', $item->quantity);

            Log::channel('payments')->info('Stock restored for cancelled order', [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item->quantity,
                'before' => $before,
                'after' => $before + $item->quantity,
                'by_user_id' => $by->id,
            ]);
        }
    }

    private function ensureInsideTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Inventory changes must run inside a database transaction.');
        }
    }
}
