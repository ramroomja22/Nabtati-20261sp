<?php

namespace Tests\Feature\Manager;

use App\Models\Category;
use App\Models\Nursery;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Use Case: Manage Product Catalog (الفئات)
 */
class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private Nursery $nursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->nursery = Nursery::factory()->create();
        Sanctum::actingAs($this->nursery->manager);
    }

    public function test_manager_sees_only_own_categories(): void
    {
        Category::factory()->count(2)->for($this->nursery)->create();
        Category::factory()->create(); // مشتل آخر

        $this->getJson('/api/v1/manager/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_manager_can_create_update_and_delete_category(): void
    {
        $id = $this->postJson('/api/v1/manager/categories', ['name' => 'Indoor'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Indoor')
            ->json('data.id');

        $this->putJson("/api/v1/manager/categories/{$id}", ['name' => 'Indoor Plants'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Indoor Plants');

        $this->deleteJson("/api/v1/manager/categories/{$id}")->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_category_name_is_unique_per_nursery_only(): void
    {
        Category::factory()->for($this->nursery)->create(['name' => 'Seeds']);
        Category::factory()->create(['name' => 'Outdoor']); // نفس الاسم مسموح لأنه في مشتل آخر

        $this->postJson('/api/v1/manager/categories', ['name' => 'Seeds'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->postJson('/api/v1/manager/categories', ['name' => 'Outdoor'])->assertCreated();
    }

    public function test_deleting_category_keeps_its_products_uncategorized(): void
    {
        $category = Category::factory()->for($this->nursery)->create();
        $product = Product::factory()->for($this->nursery)->create(['category_id' => $category->id]);

        $this->deleteJson("/api/v1/manager/categories/{$category->id}")->assertOk();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => null]);
    }

    public function test_manager_cannot_touch_another_nurserys_category(): void
    {
        $foreign = Category::factory()->create(['name' => 'Foreign']);

        $this->putJson("/api/v1/manager/categories/{$foreign->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/v1/manager/categories/{$foreign->id}")->assertNotFound();

        $this->assertDatabaseHas('categories', ['id' => $foreign->id, 'name' => 'Foreign']);
    }
}
