<?php

namespace Tests\Feature\Encyclopedia;

use App\Models\Nursery;
use App\Models\PlantType;
use App\Models\Product;
use App\Models\SoilType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EncyclopediaImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_uploads_and_replaces_plant_type_image(): void
    {
        $plantType = PlantType::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson("/api/v1/admin/plant-types/{$plantType->id}/image", [
            'image' => UploadedFile::fake()->create('pothos.jpg', 200, 'image/jpeg'),
        ])->assertOk();

        $firstPath = $plantType->fresh()->image_path;
        Storage::disk('public')->assertExists($firstPath);

        $this->postJson("/api/v1/admin/plant-types/{$plantType->id}/image", [
            'image' => UploadedFile::fake()->create('pothos-new.png', 200, 'image/png'),
        ])
            ->assertOk()
            ->assertJsonPath('data.image_url', Storage::disk('public')->url($plantType->fresh()->image_path));

        Storage::disk('public')->assertMissing($firstPath);
    }

    public function test_admin_uploads_soil_type_image(): void
    {
        $soilType = SoilType::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson("/api/v1/admin/soil-types/{$soilType->id}/image", [
            'image' => UploadedFile::fake()->create('cactus-mix.webp', 200, 'image/webp'),
        ])->assertOk();

        $this->assertNotNull($soilType->fresh()->image_path);
    }

    public function test_image_upload_is_validated_and_admin_only(): void
    {
        $plantType = PlantType::factory()->create();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson("/api/v1/admin/plant-types/{$plantType->id}/image", [
            'image' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors(['image']);

        Sanctum::actingAs(User::factory()->nurseryManager()->create());
        $this->postJson("/api/v1/admin/plant-types/{$plantType->id}/image", [
            'image' => UploadedFile::fake()->create('pothos.jpg', 200, 'image/jpeg'),
        ])->assertForbidden();
    }

    public function test_plant_type_details_show_where_it_is_sold(): void
    {
        $plantType = PlantType::factory()->create();
        $nursery = Nursery::factory()->create(['name' => 'مشتل الياسمين']);

        $cheap = Product::factory()->for($nursery)->create(['plant_type_id' => $plantType->id, 'price' => 10000]);
        $expensive = Product::factory()->create(['plant_type_id' => $plantType->id, 'price' => 40000, 'stock_quantity' => 0]);
        Product::factory()->hidden()->create(['plant_type_id' => $plantType->id]);
        Product::factory()->for(Nursery::factory()->inactive())->create(['plant_type_id' => $plantType->id]);
        Product::factory()->create();

        $this->getJson("/api/v1/plant-types/{$plantType->id}")
            ->assertOk()
            ->assertJsonPath('data.image_url', null)
            ->assertJsonCount(2, 'data.available_in')
            ->assertJsonPath('data.available_in.0.product_id', $cheap->id)
            ->assertJsonPath('data.available_in.0.nursery.name', 'مشتل الياسمين')
            ->assertJsonPath('data.available_in.0.in_stock', true)
            ->assertJsonPath('data.available_in.1.product_id', $expensive->id)
            ->assertJsonPath('data.available_in.1.in_stock', false);

        $this->getJson('/api/v1/plant-types')->assertOk()->assertJsonMissingPath('data.0.available_in');
    }

    public function test_soil_type_details_show_where_it_is_sold(): void
    {
        $soilType = SoilType::factory()->create();
        $product = Product::factory()->soil()->create(['soil_type_id' => $soilType->id]);

        $this->getJson("/api/v1/soil-types/{$soilType->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.available_in')
            ->assertJsonPath('data.available_in.0.product_id', $product->id)
            ->assertJsonPath('data.available_in.0.product_type', 'soil');
    }
}
