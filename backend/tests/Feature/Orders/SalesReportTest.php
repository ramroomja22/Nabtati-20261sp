<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Payments\PaymentTestCase;

class SalesReportTest extends PaymentTestCase
{
    public function test_report_sums_only_completed_orders_of_the_manager_nursery(): void
    {
        $this->order->update(['status' => OrderStatus::Completed, 'products_total' => 60000, 'delivery_fee' => 7000, 'arrangement_fee' => 15000, 'total_price' => 82000]);

        $second = $this->makeOrder([$this->productA->id => 4]);
        $second->update(['status' => OrderStatus::Completed, 'products_total' => 100000, 'total_price' => 100000]);

        $this->makeOrder([$this->productB->id => 1])->update(['status' => OrderStatus::Cancelled]);
        Order::factory()->status(OrderStatus::Completed)->create(['total_price' => 999999]);

        $this->productB->update(['stock_quantity' => 2]);
        Sanctum::actingAs($this->nursery->manager);

        $this->getJson('/api/v1/manager/reports/sales')
            ->assertOk()
            ->assertJsonPath('data.completed_orders', 2)
            ->assertJsonPath('data.revenue', 182000)
            ->assertJsonPath('data.products_total', 160000)
            ->assertJsonPath('data.delivery_fees', 7000)
            ->assertJsonPath('data.arrangement_fees', 15000)
            ->assertJsonPath('data.orders_by_status.completed', 2)
            ->assertJsonPath('data.orders_by_status.cancelled', 1)
            ->assertJsonPath('data.orders_by_status.pending_confirmation', 0)
            ->assertJsonPath('data.top_products.0.product_id', $this->productA->id)
            ->assertJsonPath('data.top_products.0.quantity_sold', 6)
            ->assertJsonPath('data.top_products.0.revenue', 150000)
            ->assertJsonPath('data.top_products.1.product_id', $this->productB->id)
            ->assertJsonPath('data.low_stock_products', 1)
            ->assertJsonPath('data.period.to', now()->toDateString());
    }

    public function test_report_respects_the_selected_period(): void
    {
        $this->order->update(['status' => OrderStatus::Completed]);
        $old = $this->makeOrder([$this->productA->id => 1]);
        $old->update(['status' => OrderStatus::Completed]);
        $old->forceFill(['created_at' => now()->subDays(60)])->save();
        Sanctum::actingAs($this->nursery->manager);

        $this->getJson('/api/v1/manager/reports/sales')->assertOk()->assertJsonPath('data.completed_orders', 1);

        $from = now()->subDays(90)->toDateString();
        $to = now()->toDateString();
        $this->getJson("/api/v1/manager/reports/sales?from={$from}&to={$to}")
            ->assertOk()
            ->assertJsonPath('data.completed_orders', 2);
    }

    public function test_report_validates_dates_and_is_for_managers_only(): void
    {
        Sanctum::actingAs($this->nursery->manager);
        $this->getJson('/api/v1/manager/reports/sales?from=2026-12-10&to=2026-12-01')
            ->assertStatus(422)->assertJsonValidationErrors(['to']);
        $this->getJson('/api/v1/manager/reports/sales?from=10-12-2026')
            ->assertStatus(422)->assertJsonValidationErrors(['from']);
        $this->getJson('/api/v1/manager/reports/sales?to=2026-12-15')
            ->assertOk()->assertJsonPath('data.period.from', '2026-11-16');

        Sanctum::actingAs($this->customer);
        $this->getJson('/api/v1/manager/reports/sales')->assertForbidden();
    }
}
