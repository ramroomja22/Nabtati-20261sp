<?php

namespace Tests\Feature\SpecialRequests;

use App\Enums\PaymentStatus;
use App\Enums\SpecialRequestStatus;
use App\Models\Nursery;
use App\Models\Product;
use App\Models\SpecialRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SpecialRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Nursery $nursery;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->customer = User::factory()->create();
        $this->nursery = Nursery::factory()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nursery_id' => $this->nursery->id,
            'request_type' => 'garden_landscaping',
            'details' => 'تنسيق حديقة بمساحة 40 متراً',
            'location_address' => 'دمشق - المزة',
            'required_date' => today()->addDays(10)->toDateString(),
        ], $overrides);
    }

    private function sendQuotation(SpecialRequest $specialRequest, int $price = 300000)
    {
        Sanctum::actingAs($this->nursery->manager);

        return $this->postJson("/api/v1/manager/special-requests/{$specialRequest->id}/quotations", [
            'price' => $price,
            'workers_count' => 3,
            'duration' => 'يومان',
            'details' => 'يشمل التربة والورود والعمالة',
        ]);
    }

    public function test_customer_submits_special_request_with_products_and_manager_is_notified(): void
    {
        $product = Product::factory()->for($this->nursery)->create(['price' => 15000]);
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/special-requests', $this->payload([
            'items' => [['product_id' => $product->id, 'quantity' => 4]],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.request_type_label', 'تنسيق حديقة')
            ->assertJsonPath('data.items.0.unit_price', 15000)
            ->assertJsonPath('data.items.0.quantity', 4)
            ->assertJsonPath('data.payment_instructions', null);

        $this->assertSame(1, $this->nursery->manager->notifications()->where('type', 'special_request_update')->count());
    }

    public function test_special_request_is_validated(): void
    {
        $foreignProduct = Product::factory()->create();
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/special-requests', $this->payload([
            'request_type' => 'wedding',
            'required_date' => today()->toDateString(),
            'details' => '',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['request_type', 'required_date', 'details']);

        $this->postJson('/api/v1/special-requests', $this->payload([
            'items' => [['product_id' => $foreignProduct->id, 'quantity' => 1]],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        $inactive = Nursery::factory()->inactive()->create();
        $this->postJson('/api/v1/special-requests', $this->payload(['nursery_id' => $inactive->id]))->assertNotFound();
    }

    public function test_full_flow_from_request_to_completion(): void
    {
        Sanctum::actingAs($this->customer);
        $id = $this->postJson('/api/v1/special-requests', $this->payload())->assertCreated()->json('data.id');
        $specialRequest = SpecialRequest::find($id);

        $quotationId = $this->sendQuotation($specialRequest)
            ->assertOk()
            ->assertJsonPath('data.status', 'quotation_sent')
            ->json('data.quotations.0.id');

        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/special-requests/{$id}/quotations/{$quotationId}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'quotation_accepted')
            ->assertJsonPath('data.total_price', 300000)
            ->assertJsonPath('data.payment_instructions.amount', 300000);

        $paymentId = $this->postJson("/api/v1/special-requests/{$id}/payments", [
            'proof' => UploadedFile::fake()->create('proof.jpg', 200, 'image/jpeg'),
        ])->assertCreated()->assertJsonPath('data.special_request_id', $id)->json('data.id');

        Sanctum::actingAs($this->nursery->manager);
        $start = now()->addDays(5)->setTime(9, 0)->format('Y-m-d H:i');
        $end = now()->addDays(5)->setTime(15, 0)->format('Y-m-d H:i');

        $this->postJson("/api/v1/manager/special-requests/{$id}/schedule", ['start_at' => $start, 'end_at' => $end])
            ->assertStatus(409);

        $this->postJson("/api/v1/manager/special-requests/{$id}/payments/{$paymentId}/confirm")
            ->assertOk()
            ->assertJsonPath('data.payments.0.status', 'confirmed');

        $this->postJson("/api/v1/manager/special-requests/{$id}/schedule", ['start_at' => $start, 'end_at' => $end])
            ->assertOk()
            ->assertJsonPath('data.status', 'scheduled')
            ->assertJsonPath('data.scheduled_start_at', $start);

        $this->postJson("/api/v1/manager/special-requests/{$id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertSame(4, $this->customer->notifications()->count());
    }

    public function test_new_quotation_replaces_the_previous_one(): void
    {
        $specialRequest = SpecialRequest::factory()->for($this->customer)->for($this->nursery)->create();

        $firstId = $this->sendQuotation($specialRequest, 300000)->json('data.quotations.0.id');
        $this->sendQuotation($specialRequest, 250000)
            ->assertOk()
            ->assertJsonCount(2, 'data.quotations')
            ->assertJsonPath('data.quotations.0.status', 'sent')
            ->assertJsonPath('data.quotations.1.status', 'cancelled');

        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/special-requests/{$specialRequest->id}/quotations/{$firstId}/accept")->assertStatus(409);
    }

    public function test_manager_rejects_request_with_reason(): void
    {
        $specialRequest = SpecialRequest::factory()->for($this->customer)->for($this->nursery)->create();
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson("/api/v1/manager/special-requests/{$specialRequest->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        $this->postJson("/api/v1/manager/special-requests/{$specialRequest->id}/reject", ['reason' => 'لا يوجد عمال متاحون بهذا التاريخ'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'لا يوجد عمال متاحون بهذا التاريخ');

        $this->sendQuotation($specialRequest)->assertStatus(409);
        $this->assertStringContainsString('لا يوجد عمال متاحون', $this->customer->notifications()->latest('id')->value('message'));
    }

    public function test_payment_rules_for_special_requests(): void
    {
        $specialRequest = SpecialRequest::factory()->for($this->customer)->for($this->nursery)->create();
        Sanctum::actingAs($this->customer);

        $this->postJson("/api/v1/special-requests/{$specialRequest->id}/payments", [
            'proof' => UploadedFile::fake()->create('proof.jpg', 200, 'image/jpeg'),
        ])->assertStatus(409);

        $specialRequest->update(['status' => SpecialRequestStatus::QuotationAccepted, 'total_price' => 100000]);
        $paymentId = $this->postJson("/api/v1/special-requests/{$specialRequest->id}/payments", [
            'proof' => UploadedFile::fake()->create('proof.jpg', 200, 'image/jpeg'),
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($this->nursery->manager);
        $this->postJson("/api/v1/manager/special-requests/{$specialRequest->id}/payments/{$paymentId}/request-resubmit")
            ->assertOk()
            ->assertJsonPath('data.payments.0.status', 'resubmit_required');
        $this->postJson("/api/v1/manager/special-requests/{$specialRequest->id}/payments/{$paymentId}/confirm")
            ->assertStatus(409);

        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/special-requests/{$specialRequest->id}/payments", [
            'proof' => UploadedFile::fake()->create('proof2.jpg', 200, 'image/jpeg'),
        ])->assertCreated();

        $this->assertSame(2, $specialRequest->payments()->count());
        $this->assertSame(1, $specialRequest->payments()->where('status', PaymentStatus::PendingReview)->count());
    }

    public function test_lists_show_only_own_requests(): void
    {
        $mine = SpecialRequest::factory()->for($this->customer)->for($this->nursery)->create();
        SpecialRequest::factory()->for($this->nursery)->status(SpecialRequestStatus::Completed)->create();
        SpecialRequest::factory()->create();

        Sanctum::actingAs($this->customer);
        $this->getJson('/api/v1/special-requests')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);

        Sanctum::actingAs($this->nursery->manager);
        $this->getJson('/api/v1/manager/special-requests')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/manager/special-requests?status=submitted')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.id', $this->customer->id);
    }

    public function test_users_cannot_access_other_requests(): void
    {
        $specialRequest = SpecialRequest::factory()->create();

        Sanctum::actingAs($this->customer);
        $this->getJson("/api/v1/special-requests/{$specialRequest->id}")->assertNotFound();

        Sanctum::actingAs($this->nursery->manager);
        $this->getJson("/api/v1/manager/special-requests/{$specialRequest->id}")->assertNotFound();
        $this->postJson("/api/v1/manager/special-requests/{$specialRequest->id}/reject", ['reason' => 'x'])->assertNotFound();
        $this->sendQuotation($specialRequest)->assertNotFound();

        $this->postJson('/api/v1/special-requests', $this->payload())->assertForbidden();
    }
}
