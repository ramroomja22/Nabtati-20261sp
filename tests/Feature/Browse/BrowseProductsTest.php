<?php

namespace Tests\Feature\Browse;

use App\Models\Nursery;
use App\Models\PlantType;
use App\Models\Product;
use App\Models\SoilType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Use Cases: Browse Products + Search Products (زائر بدون تسجيل دخول)
 */
class BrowseProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_only_visible_products_from_active_nurseries(): void
    {
        Product::factory()->count(2)->create();
        Product::factory()->hidden()->create(['name' => 'Hidden one']);
        Product::factory()->for(Nursery::factory()->inactive())->create(['name' => 'Pending nursery product']);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['name' => 'Hidden one'])
            ->assertJsonMissing(['name' => 'Pending nursery product'])
            ->assertJsonStructure(['data' => [['id', 'name', 'product_type', 'price', 'in_stock', 'image_url', 'nursery' => ['id', 'name']]], 'meta']);
    }

    public function test_guest_can_search_by_product_name_or_plant_type_name(): void
    {
        $pothos = PlantType::factory()->create(['common_name' => 'البوتس']);
        Product::factory()->create(['name' => 'Golden Pothos']);
        Product::factory()->create(['name' => 'Green climber', 'plant_type_id' => $pothos->id]);
        Product::factory()->create(['name' => 'Rose']);

        $this->getJson('/api/v1/products?search=Pothos')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Golden Pothos');

        $this->getJson('/api/v1/products?search=البوتس')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Green climber');
    }

    public function test_guest_can_filter_by_type_price_stock_and_nursery(): void
    {
        $nursery = Nursery::factory()->create();
        Product::factory()->for($nursery)->create(['price' => 10000]);
        Product::factory()->for($nursery)->create(['price' => 30000]);
        Product::factory()->for($nursery)->outOfStock()->create(['price' => 20000]);
        Product::factory()->soil()->create(['price' => 15000]);

        $this->getJson('/api/v1/products?product_type=soil')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?min_price=15000&max_price=25000')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/products?in_stock=1')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson("/api/v1/products?nursery_id={$nursery->id}")->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_guest_can_filter_by_plant_needs_from_encyclopedia(): void
    {
        $lowLight = PlantType::factory()->create(['light_level' => 'low', 'care_level' => 'easy']);
        $brightLight = PlantType::factory()->create(['light_level' => 'bright', 'care_level' => 'hard']);
        Product::factory()->create(['plant_type_id' => $lowLight->id]);
        Product::factory()->create(['plant_type_id' => $brightLight->id]);

        $this->getJson('/api/v1/products?light_level=low')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?care_level=hard')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_guest_can_sort_products_by_price(): void
    {
        Product::factory()->create(['price' => 30000]);
        Product::factory()->create(['price' => 10000]);
        Product::factory()->create(['price' => 20000]);

        $prices = $this->getJson('/api/v1/products?sort=price_asc')->assertOk()->json('data.*.price');
        $this->assertSame([10000, 20000, 30000], $prices);

        $prices = $this->getJson('/api/v1/products?sort=price_desc')->assertOk()->json('data.*.price');
        $this->assertSame([30000, 20000, 10000], $prices);
    }

    public function test_invalid_browse_filters_are_rejected(): void
    {
        $this->getJson('/api/v1/products?min_price=5000&max_price=1000&sort=random&product_type=tree')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['max_price', 'sort', 'product_type']);
    }

    public function test_guest_can_view_product_details_with_care_info_and_nursery(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.nursery.id', $product->nursery_id)
            ->assertJsonStructure(['data' => [
                'nursery' => ['name', 'store_status', 'delivery_available', 'arrangement_available'],
                'plant_type' => ['common_name', 'care' => ['watering', 'light', 'temperature']],
            ]]);
    }

    public function test_seeds_and_soil_details_are_returned(): void
    {
        $soil = SoilType::factory()->create();
        $seeds = Product::factory()->seeds()->create();
        $seeds->seedDetail()->create([
            'germination_soil_id' => $soil->id,
            'sowing_instructions' => 'x', 'planting_season' => 'Spring', 'germination_days' => 7, 'germination_care' => 'y',
        ]);
        $soilProduct = Product::factory()->soil()->create();

        $this->getJson("/api/v1/products/{$seeds->id}")
            ->assertOk()
            ->assertJsonPath('data.seed_details.germination_days', 7)
            ->assertJsonPath('data.seed_details.germination_soil.id', $soil->id);

        $this->getJson("/api/v1/products/{$soilProduct->id}")
            ->assertOk()
            ->assertJsonPath('data.plant_type', null)
            ->assertJsonPath('data.soil_type.id', $soilProduct->soil_type_id);
    }

    public function test_hidden_product_or_pending_nursery_product_returns_404(): void
    {
        $hidden = Product::factory()->hidden()->create();
        $pending = Product::factory()->for(Nursery::factory()->inactive())->create();

        $this->getJson("/api/v1/products/{$hidden->id}")->assertNotFound();
        $this->getJson("/api/v1/products/{$pending->id}")->assertNotFound();
        $this->getJson('/api/v1/products/999999')->assertNotFound();
    }
}
