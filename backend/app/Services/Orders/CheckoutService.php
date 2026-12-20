<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\ReceiveType;
use App\Enums\StoreStatus;
use App\Events\OrderPlaced;
use App\Models\Nursery;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Use Cases: Manage Orders (إنشاء الطلب) + Choose Delivery or Pickup + Select Arrangement/Design Service
 *
 * السلة موجودة في التطبيق. عند الإتمام يرسلها التطبيق، والخادم:
 * 1. يتحقق من كل منتج (ظاهر، من مشتل مفعّل، والكمية متوفرة).
 * 2. يقسّمها تلقائياً إلى طلب مستقل لكل مشتل.
 * 3. يحسب بنفسه الأسعار ورسوم التوصيل والترتيب (لا يثق بأي سعر من التطبيق).
 *
 * ملاحظة مهمة: إنشاء الطلب لا يخصم المخزون. الخصم يتم فقط عند تأكيد الدفع (الخطوة 10).
 */
class CheckoutService
{
    public function __construct(private readonly DeliveryFeeCalculator $deliveryFees)
    {
    }

    /**
     * معاينة السلة قبل الإتمام: لا يُحفظ أي شيء.
     */
    public function preview(array $data): array
    {
        [$groups, $unavailable] = $this->buildGroups($data);

        return [
            'orders' => $groups->map(fn (array $group) => $this->presentGroup($group))->values()->all(),
            'unavailable_product_ids' => $unavailable,
            'grand_total' => round($groups->sum('total_price'), 2),
            'can_checkout' => $unavailable === [] && $groups->every(fn ($g) => $g['issues'] === []),
        ];
    }

    /**
     * إنشاء الطلبات (طلب لكل مشتل) داخل Transaction واحدة.
     *
     * @return Collection<int, Order>
     */
    public function place(User $customer, array $data): Collection
    {
        [$groups, $unavailable] = $this->buildGroups($data);

        $this->ensureCanCheckout($groups, $unavailable);

        $orders = DB::transaction(function () use ($customer, $data, $groups) {
            return $groups->map(function (array $group) use ($customer, $data) {
                $isDelivery = $group['receive_type'] === ReceiveType::Delivery;

                $order = Order::create([
                    'user_id' => $customer->id,
                    'nursery_id' => $group['nursery']->id,
                    'status' => OrderStatus::PendingConfirmation,
                    'receive_type' => $group['receive_type'],
                    'delivery_address' => $isDelivery ? $data['delivery_address'] : null,
                    'delivery_latitude' => $isDelivery ? $data['delivery_latitude'] : null,
                    'delivery_longitude' => $isDelivery ? $data['delivery_longitude'] : null,
                    'delivery_fee' => $group['delivery_fee'],
                    'arrangement_fee' => $group['arrangement_fee'],
                    'products_total' => $group['products_total'],
                    'total_price' => $group['total_price'],
                ]);

                foreach ($group['items'] as $item) {
                    $order->items()->create([
                        'product_id' => $item['product']->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'], // السعر وقت الطلب
                    ]);
                }

                return $order;
            })->values();
        });

        foreach ($orders as $order) {
            OrderPlaced::dispatch($order);

            Log::channel('orders')->info('Order placed', [
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'nursery_id' => $order->nursery_id,
                'total_price' => $order->total_price,
            ]);
        }

        return $orders;
    }

    // ------------------------------------------------------------------

    /**
     * يجمع منتجات السلة حسب المشتل ويحسب كل شيء لكل مجموعة.
     *
     * @return array{0: Collection<int, array>, 1: array<int>}
     */
    private function buildGroups(array $data): array
    {
        $quantities = collect($data['items'])->mapWithKeys(fn ($i) => [(int) $i['product_id'] => (int) $i['quantity']]);

        $products = Product::query()
            ->visible()
            ->with('nursery')
            ->whereIn('id', $quantities->keys())
            ->get()
            ->keyBy('id');

        $unavailable = $quantities->keys()->diff($products->keys())->values()->all();

        $options = collect($data['options'] ?? [])->keyBy(fn ($o) => (int) $o['nursery_id']);

        $groups = $products
            ->groupBy('nursery_id')
            ->map(fn (Collection $nurseryProducts) => $this->buildGroup(
                $nurseryProducts->first()->nursery,
                $nurseryProducts,
                $quantities,
                $options->get($nurseryProducts->first()->nursery_id, []),
                $data,
            ))
            ->values();

        return [$groups, $unavailable];
    }

    private function buildGroup(Nursery $nursery, Collection $products, Collection $quantities, array $option, array $data): array
    {
        $receiveType = ReceiveType::from($option['receive_type'] ?? $data['receive_type']);
        $arrangementRequested = (bool) ($option['arrangement_requested'] ?? false);

        $issues = [];
        $warnings = [];

        // ---- حالة المتجر ----
        if ($nursery->store_status === StoreStatus::Closed) {
            $issues[] = 'This nursery is currently closed and is not accepting orders.';
        } elseif ($nursery->store_status === StoreStatus::Busy) {
            $warnings[] = 'This nursery is busy right now, so your order may take longer than usual.';
        }

        // ---- المنتجات والكميات (السعر من قاعدة البيانات وليس من التطبيق) ----
        $items = $products->map(function (Product $product) use ($quantities, &$issues) {
            $quantity = $quantities[$product->id];

            if ($quantity > $product->stock_quantity) {
                $issues[] = $product->stock_quantity === 0
                    ? "\"{$product->name}\" is out of stock."
                    : "Only {$product->stock_quantity} of \"{$product->name}\" are available.";
            }

            return [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => (float) $product->price,
                'line_total' => round((float) $product->price * $quantity, 2),
            ];
        })->values();

        $productsTotal = round($items->sum('line_total'), 2);

        // ---- التوصيل أو الاستلام ----
        $deliveryFee = 0.0;
        $distanceKm = null;

        if ($receiveType === ReceiveType::Delivery) {
            if (! $nursery->delivery_service_available) {
                $issues[] = 'This nursery does not offer delivery. Please choose pickup.';
            } elseif (isset($data['delivery_latitude'], $data['delivery_longitude'])) {
                $delivery = $this->deliveryFees->calculate(
                    $nursery,
                    (float) $data['delivery_latitude'],
                    (float) $data['delivery_longitude'],
                );
                $distanceKm = $delivery['distance_km'];
                $deliveryFee = $delivery['fee'];
            }
        }

        // ---- خدمة الترتيب / التصميم ----
        $arrangementFee = 0.0;

        if ($arrangementRequested) {
            if (! $nursery->arrangement_service_available) {
                $issues[] = 'This nursery does not offer the arrangement/design service.';
            } else {
                $arrangementFee = (float) $nursery->arrangement_fee;
            }
        }

        return [
            'nursery' => $nursery,
            'receive_type' => $receiveType,
            'arrangement_requested' => $arrangementRequested,
            'items' => $items,
            'distance_km' => $distanceKm,
            'products_total' => $productsTotal,
            'delivery_fee' => $deliveryFee,
            'arrangement_fee' => $arrangementFee,
            'total_price' => round($productsTotal + $deliveryFee + $arrangementFee, 2),
            'issues' => $issues,
            'warnings' => $warnings,
        ];
    }

    private function ensureCanCheckout(Collection $groups, array $unavailable): void
    {
        $errors = [];

        if ($unavailable !== []) {
            $errors['items'][] = 'Some products are no longer available: #'.implode(', #', $unavailable).'.';
        }

        foreach ($groups as $group) {
            foreach ($group['issues'] as $issue) {
                $errors['orders'][] = "{$group['nursery']->name}: {$issue}";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function presentGroup(array $group): array
    {
        $nursery = $group['nursery'];

        return [
            'nursery' => [
                'id' => $nursery->id,
                'name' => $nursery->name,
                'store_status' => $nursery->store_status?->value,
                'delivery_available' => $nursery->delivery_service_available,
                'arrangement_available' => $nursery->arrangement_service_available,
                'arrangement_fee' => (float) $nursery->arrangement_fee,
            ],
            'receive_type' => $group['receive_type']->value,
            'arrangement_requested' => $group['arrangement_requested'],
            'items' => $group['items']->map(fn (array $item) => [
                'product_id' => $item['product']->id,
                'name' => $item['product']->name,
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'line_total' => $item['line_total'],
                'available_stock' => $item['product']->stock_quantity,
            ])->all(),
            'distance_km' => $group['distance_km'],
            'products_total' => $group['products_total'],
            'delivery_fee' => $group['delivery_fee'],
            'arrangement_fee' => $group['arrangement_fee'],
            'total_price' => $group['total_price'],
            'issues' => $group['issues'],
            'warnings' => $group['warnings'],
        ];
    }
}
