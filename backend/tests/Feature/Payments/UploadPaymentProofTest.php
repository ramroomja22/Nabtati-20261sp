<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * Use Case: Upload Payment Proof
 */
class UploadPaymentProofTest extends PaymentTestCase
{
    public function test_customer_uploads_payment_proof_and_manager_is_notified(): void
    {
        Sanctum::actingAs($this->customer);

        $this->post("/api/v1/orders/{$this->order->id}/payments", [
            'proof' => $this->proofFile(),
            'amount' => 1, // يُتجاهل: المبلغ يؤخذ من الطلب
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending_review')
            ->assertJsonPath('data.amount', 60000);

        $payment = Payment::first();
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertStringStartsWith("payment-proofs/{$this->order->id}/", $payment->proof_path);

        $this->assertSame(1, $this->nursery->manager->notifications()->count());
        $this->assertSame(OrderStatus::PendingConfirmation, $this->order->fresh()->status);
    }

    public function test_proof_file_is_validated(): void
    {
        Sanctum::actingAs($this->customer);

        $this->post("/api/v1/orders/{$this->order->id}/payments", [])
            ->assertStatus(422)->assertJsonValidationErrors(['proof']);

        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile('doc.pdf', 100, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors(['proof']);

        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile('big.jpg', 6000)])
            ->assertStatus(422)->assertJsonValidationErrors(['proof']);

        $this->assertSame(0, Payment::count());
    }

    public function test_customer_cannot_pay_for_another_customers_order(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile()])->assertNotFound();

        Sanctum::actingAs($this->nursery->manager);
        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile()])->assertForbidden();

        $this->assertSame(0, Payment::count());
    }

    public function test_only_one_proof_can_be_under_review_but_resubmission_is_allowed(): void
    {
        Sanctum::actingAs($this->customer);

        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile()])->assertCreated();
        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile()])->assertStatus(409);

        Payment::first()->update(['status' => PaymentStatus::ResubmitRequired]);

        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile()])->assertCreated();
        $this->assertSame(2, Payment::count());
    }

    public function test_cannot_pay_for_order_that_is_not_pending(): void
    {
        $this->order->update(['status' => OrderStatus::Cancelled]);
        Sanctum::actingAs($this->customer);

        $this->post("/api/v1/orders/{$this->order->id}/payments", ['proof' => $this->proofFile()])->assertStatus(409);

        $this->assertSame(0, Payment::count());
        $this->assertSame([], Storage::disk('local')->allFiles(), 'The uploaded file must be removed when saving fails');
    }

    public function test_order_details_show_payment_attempts(): void
    {
        $this->makePayment($this->order);
        Sanctum::actingAs($this->customer);

        $this->getJson("/api/v1/orders/{$this->order->id}")
            ->assertOk()
            ->assertJsonPath('data.payments.0.status', 'pending_review')
            ->assertJsonPath('data.payment_instructions', null); // لا داعي للتعليمات وهناك إثبات قيد المراجعة
    }
}
