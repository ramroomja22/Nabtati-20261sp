<?php

namespace Tests\Feature\Browse;

use App\Models\Category;
use App\Models\Nursery;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Use Case: Browse Nurseries (زائر بدون تسجيل دخول)
 */
class BrowseNurseriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_only_active_nurseries(): void
    {
        Nursery::factory()->count(2)->create();
        Nursery::factory()->inactive()->create(['name' => 'Pending']);

        $this->getJson('/api/v1/nurseries')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['name' => 'Pending'])
            ->assertJsonStructure(['data' => [['id', 'name', 'location', 'store_status', 'services', 'wallet', 'products_count']], 'meta']);
    }

    public function test_products_count_includes_only_visible_products(): void
    {
        $nursery = Nursery::factory()->create();
        Product::factory()->count(3)->for($nursery)->create();
        Product::factory()->hidden()->for($nursery)->create();

        $this->getJson('/api/v1/nurseries')
            ->assertOk()
            ->assertJsonPath('data.0.products_count', 3);
    }

    public function test_guest_can_filter_nurseries_by_services_and_search(): void
    {
        Nursery::factory()->create(['name' => 'Delivery Garden', 'delivery_service_available' => true]);
        Nursery::factory()->create(['name' => 'Pickup Only', 'delivery_service_available' => false, 'arrangement_service_available' => true]);

        $this->getJson('/api/v1/nurseries?delivery=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Delivery Garden');

        $this->getJson('/api/v1/nurseries?arrangement=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Pickup Only');

        $this->getJson('/api/v1/nurseries?search=Pickup')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_nurseries_are_sorted_by_distance_when_location_is_sent(): void
    {
        // موقع المستخدم: 33.5000, 36.3000
        Nursery::factory()->create(['name' => 'Far', 'latitude' => 33.7000, 'longitude' => 36.5000]);
        Nursery::factory()->create(['name' => 'Near', 'latitude' => 33.5050, 'longitude' => 36.3050]);

        $response = $this->getJson('/api/v1/nurseries?latitude=33.5&longitude=36.3')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Near')
            ->assertJsonPath('data.1.name', 'Far');

        $near = $response->json('data.0.distance_km');
        $this->assertGreaterThan(0.5, $near);
        $this->assertLessThan(1.0, $near); // تقريباً 0.72 كم
    }

    public function test_location_requires_both_coordinates(): void
    {
        $this->getJson('/api/v1/nurseries?latitude=33.5')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['longitude']);
    }

    public function test_guest_can_view_active_nursery_but_not_pending_one(): void
    {
        $active = Nursery::factory()->create();
        $pending = Nursery::factory()->inactive()->create();

        $this->getJson("/api/v1/nurseries/{$active->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $active->id);

        $this->getJson("/api/v1/nurseries/{$pending->id}")->assertNotFound();
        $this->getJson('/api/v1/nurseries/abc')->assertNotFound();
    }

    public function test_nursery_categories_show_visible_product_counts(): void
    {
        $nursery = Nursery::factory()->create();
        $category = Category::factory()->for($nursery)->create(['name' => 'Indoor']);
        Product::factory()->count(2)->for($nursery)->create(['category_id' => $category->id]);
        Product::factory()->hidden()->for($nursery)->create(['category_id' => $category->id]);

        $this->getJson("/api/v1/nurseries/{$nursery->id}/categories")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.products_count', 2);
    }

    public function test_nursery_products_endpoint_returns_only_that_nurserys_visible_products(): void
    {
        $nursery = Nursery::factory()->create();
        Product::factory()->count(2)->for($nursery)->create();
        Product::factory()->hidden()->for($nursery)->create();
        Product::factory()->count(3)->create(); // مشتل آخر

        $this->getJson("/api/v1/nurseries/{$nursery->id}/products?nursery_id=999")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $pending = Nursery::factory()->inactive()->create();
        $this->getJson("/api/v1/nurseries/{$pending->id}/products")->assertNotFound();
    }
}
