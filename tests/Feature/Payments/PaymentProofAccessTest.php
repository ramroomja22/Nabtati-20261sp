<?php

namespace Tests\Feature\Payments;

use App\Models\Nursery;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * صورة إثبات الدفع محمية: لصاحب الطلب ولمسؤول مشتله فقط
 */
class PaymentProofAccessTest extends PaymentTestCase
{
    public function test_proof_is_visible_to_the_customer_and_the_nursery_manager_only(): void
    {
        $payment = $this->makePayment($this->order);
        $url = "/api/v1/payments/{$payment->id}/proof";

        $this->getJson($url)->assertUnauthorized();

        Sanctum::actingAs($this->customer);
        $this->get($url)->assertOk();

        Sanctum::actingAs($this->nursery->manager);
        $this->get($url)->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson($url)->assertNotFound();

        Sanctum::actingAs(Nursery::factory()->create()->manager);
        $this->getJson($url)->assertNotFound();
    }

    public function test_proof_files_are_not_stored_on_the_public_disk(): void
    {
        $payment = $this->makePayment($this->order);

        $this->assertFalse(str_starts_with($payment->proof_path, 'public/'));
        $this->assertStringContainsString('/api/v1/payments/', \App\Http\Resources\PaymentResource::make($payment)->resolve()['proof_url']);
    }
}
