<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentStatus;
use App\Models\Nursery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * بيانات مشتركة لاختبارات الدفع:
 * طلب بانتظار التأكيد فيه: منتج A × 2 (المخزون 10) + منتج B × 1 (المخزون 3) = 60000 ل.س
 */
abstract class PaymentTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Nursery $nursery;

    protected Product $productA;

    protected Product $productB;

    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->customer = User::factory()->create();
        $this->nursery = Nursery::factory()->create();
        $this->productA = Product::factory()->for($this->nursery)->create(['price' => 25000, 'stock_quantity' => 10]);
        $this->productB = Product::factory()->for($this->nursery)->create(['price' => 10000, 'stock_quantity' => 3]);

        $this->order = $this->makeOrder([$this->productA->id => 2, $this->productB->id => 1]);
    }

    /** @param array<int, int> $items  product_id => quantity */
    protected function makeOrder(array $items, ?User $customer = null): Order
    {
        $order = Order::factory()->for($customer ?? $this->customer)->for($this->nursery)->create([
            'products_total' => 60000,
            'total_price' => 60000,
        ]);

        foreach ($items as $productId => $quantity) {
            $order->items()->create([
                'product_id' => $productId,
                'quantity' => $quantity,
                'unit_price' => Product::find($productId)->price,
            ]);
        }

        return $order;
    }

    protected function makePayment(Order $order, PaymentStatus $status = PaymentStatus::PendingReview): Payment
    {
        $path = UploadedFile::fake()->create('proof.jpg', 100, 'image/jpeg')->store("payment-proofs/{$order->id}", 'local');

        return Payment::create([
            'order_id' => $order->id,
            'amount' => $order->total_price,
            'proof_path' => $path,
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    protected function proofFile(string $name = 'proof.jpg', int $kb = 200, string $mime = 'image/jpeg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, $mime);
    }
}
