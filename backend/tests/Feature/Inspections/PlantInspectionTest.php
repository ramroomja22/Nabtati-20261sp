<?php

namespace Tests\Feature\Inspections;

use App\Models\PlantInspection;
use App\Models\User;
use App\Models\UserPlant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlantInspectionTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['nabtati.plant_health.url' => 'http://plant-model.test/predict']);
        $this->customer = User::factory()->create();
        Sanctum::actingAs($this->customer);
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->create('leaf.jpg', 300, 'image/jpeg');
    }

    public function test_customer_gets_initial_assessment_for_own_plant(): void
    {
        Http::fake(['plant-model.test/*' => Http::response(['label' => 'leaf_spot', 'confidence' => 0.873, 'label_ar' => 'تبقع الأوراق'])]);
        $plant = UserPlant::factory()->for($this->customer)->create();

        $this->postJson('/api/v1/plant-inspections', ['image' => $this->image(), 'user_plant_id' => $plant->id])
            ->assertCreated()
            ->assertJsonPath('data.label', 'leaf_spot')
            ->assertJsonPath('data.label_ar', 'تبقع الأوراق')
            ->assertJsonPath('data.confidence_percent', 87)
            ->assertJsonPath('data.plant.id', $plant->id)
            ->assertJsonPath('data.disclaimer', 'هذا تقييم أولي ضمن الفئات التي يدعمها النموذج، وليس تشخيصاً نهائياً لحالة النبتة.');

        $inspection = PlantInspection::firstOrFail();
        Storage::disk('public')->assertExists($inspection->image_path);
        Http::assertSent(fn ($request) => $request->url() === 'http://plant-model.test/predict' && $request->hasFile('image'));
    }

    public function test_service_failure_returns_503_and_removes_the_image(): void
    {
        Http::fake(['plant-model.test/*' => Http::response('error', 500)]);

        $this->postJson('/api/v1/plant-inspections', ['image' => $this->image()])
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('plant_inspections', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('inspections'));
    }

    public function test_invalid_service_response_returns_503(): void
    {
        Http::fake(['plant-model.test/*' => Http::response(['result' => 'ok'])]);

        $this->postJson('/api/v1/plant-inspections', ['image' => $this->image()])->assertStatus(503);
        $this->assertDatabaseCount('plant_inspections', 0);
    }

    public function test_inspection_is_validated(): void
    {
        $foreignPlant = UserPlant::factory()->create();

        $this->postJson('/api/v1/plant-inspections', [
            'image' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            'user_plant_id' => $foreignPlant->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['image', 'user_plant_id']);
    }

    public function test_history_and_deletion_belong_to_owner(): void
    {
        Http::fake(['plant-model.test/*' => Http::response(['label' => 'healthy', 'confidence' => 0.95])]);

        $id = $this->postJson('/api/v1/plant-inspections', ['image' => $this->image()])->json('data.id');
        $foreign = PlantInspection::create(['user_id' => User::factory()->create()->id, 'image_path' => 'inspections/x.jpg', 'result' => ['label' => 'healthy', 'confidence' => 0.9]]);

        $this->getJson('/api/v1/plant-inspections')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/plant-inspections/{$id}")->assertOk()->assertJsonPath('data.label', 'healthy');
        $this->getJson("/api/v1/plant-inspections/{$foreign->id}")->assertNotFound();
        $this->deleteJson("/api/v1/plant-inspections/{$foreign->id}")->assertNotFound();

        $path = PlantInspection::find($id)->image_path;
        $this->deleteJson("/api/v1/plant-inspections/{$id}")->assertOk();
        Storage::disk('public')->assertMissing($path);
    }
}
