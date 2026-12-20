<?php

namespace Tests\Feature\Manager;

use App\Models\Category;
use App\Models\Nursery;
use App\Models\Order;
use App\Models\PlantType;
use App\Models\Product;
use App\Models\SoilType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Use Case: Manage Product Catalog (المنتجات)
 */
class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private Nursery $nursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->nursery = Nursery::factory()->create();
        Sanctum::actingAs($this->nursery->manager);
    }

    private function plantPayload(array $overrides = []): array
    {
        return array_merge([
            'product_type' => 'plant',
            'name' => 'Pothos',
            'description' => 'Easy indoor plant.',
            'price' => 25000,
            'stock_quantity' => 10,
            'plant_type_id' => PlantType::factory()->create()->id,
        ], $overrides);
    }

    // ---------------- الإضافة ----------------

    public function test_manager_can_create_plant_product(): void
    {
        $category = Category::factory()->for($this->nursery)->create();

        $this->postJson('/api/v1/manager/products', $this->plantPayload(['category_id' => $category->id]))
            ->assertCreated()
            ->assertJsonPath('data.name', 'Pothos')
            ->assertJsonPath('data.product_type', 'plant')
            ->assertJsonPath('data.price', 25000)
            ->assertJsonPath('data.in_stock', true)
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('products', ['name' => 'Pothos', 'nursery_id' => $this->nursery->id]);
    }

    public function test_manager_can_create_seeds_product_with_germination_details(): void
    {
        $this->postJson('/api/v1/manager/products', $this->plantPayload([
            'product_type' => 'seeds',
            'name' => 'Basil seeds',
            'package_amount' => 5,
            'package_unit' => 'g',
            'seed_details' => [
                'sowing_instructions' => 'Sow 0.5cm deep.',
                'planting_season' => 'Spring',
                'germination_days' => 7,
                'germination_care' => 'Keep moist.',
            ],
        ]))->assertCreated()
            ->assertJsonPath('data.product_type', 'seeds')
            ->assertJsonPath('data.package.unit', 'g')
            ->assertJsonPath('data.seed_details.germination_days', 7);

        $this->assertDatabaseCount('seed_details', 1);
    }

    public function test_manager_can_create_soil_product(): void
    {
        $soil = SoilType::factory()->create();

        $this->postJson('/api/v1/manager/products', [
            'product_type' => 'soil',
            'name' => 'Potting soil 10L',
            'description' => 'General soil.',
            'price' => 12000,
            'stock_quantity' => 40,
            'soil_type_id' => $soil->id,
            'package_amount' => 10,
            'package_unit' => 'L',
        ])->assertCreated()
            ->assertJsonPath('data.soil_type.id', $soil->id)
            ->assertJsonPath('data.plant_type', null);
    }

    public function test_product_rules_depend_on_product_type(): void
    {
        // نبات بدون نوع نبات
        $this->postJson('/api/v1/manager/products', $this->plantPayload(['plant_type_id' => null]))
            ->assertStatus(422)->assertJsonValidationErrors(['plant_type_id']);

        // بذور بدون تفاصيل إنبات
        $this->postJson('/api/v1/manager/products', $this->plantPayload(['product_type' => 'seeds']))
            ->assertStatus(422)->assertJsonValidationErrors(['seed_details']);

        // تربة بدون نوع تربة، ومعها نوع نبات (ممنوع)
        $this->postJson('/api/v1/manager/products', $this->plantPayload(['product_type' => 'soil']))
            ->assertStatus(422)->assertJsonValidationErrors(['soil_type_id', 'plant_type_id']);

        // نبات مع تفاصيل بذور (ممنوع)
        $this->postJson('/api/v1/manager/products', $this->plantPayload(['seed_details' => ['planting_season' => 'x']]))
            ->assertStatus(422)->assertJsonValidationErrors(['seed_details']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_creation_validates_basic_fields(): void
    {
        $this->postJson('/api/v1/manager/products', $this->plantPayload([
            'product_type' => 'tree',
            'price' => -1,
            'stock_quantity' => 1.5,
            'name' => '',
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['product_type', 'price', 'stock_quantity', 'name']);
    }

    public function test_category_must_belong_to_the_same_nursery(): void
    {
        $foreignCategory = Category::factory()->create();

        $this->postJson('/api/v1/manager/products', $this->plantPayload(['category_id' => $foreignCategory->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_product_is_always_created_in_the_managers_nursery(): void
    {
        $otherNursery = Nursery::factory()->create();

        $this->postJson('/api/v1/manager/products', $this->plantPayload(['nursery_id' => $otherNursery->id]))
            ->assertCreated();

        $this->assertDatabaseHas('products', ['name' => 'Pothos', 'nursery_id' => $this->nursery->id]);
        $this->assertSame(0, $otherNursery->products()->count());
    }

    // ---------------- العرض والفلترة ----------------

    public function test_manager_lists_only_own_products_with_filters(): void
    {
        Product::factory()->count(2)->for($this->nursery)->create();
        Product::factory()->soil()->for($this->nursery)->create();
        Product::factory()->for($this->nursery)->create(['stock_quantity' => 2]);
        Product::factory()->count(3)->create(); // مشتل آخر

        $this->getJson('/api/v1/manager/products')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/v1/manager/products?product_type=soil')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/manager/products?low_stock=1')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_manager_can_view_own_product_details(): void
    {
        $product = Product::factory()->seeds()->for($this->nursery)->create();
        $product->seedDetail()->create([
            'sowing_instructions' => 'x', 'planting_season' => 'Spring', 'germination_days' => 5, 'germination_care' => 'y',
        ]);

        $this->getJson("/api/v1/manager/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.seed_details.germination_days', 5);
    }

    // ---------------- التعديل ----------------

    public function test_manager_can_update_product_partially_but_not_its_type(): void
    {
        $product = Product::factory()->for($this->nursery)->create(['price' => 10000]);

        $this->putJson("/api/v1/manager/products/{$product->id}", ['price' => 15000, 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.price', 15000)
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.name', $product->name);

        $this->putJson("/api/v1/manager/products/{$product->id}", ['product_type' => 'soil'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['product_type']);
    }

    public function test_manager_can_adjust_stock(): void
    {
        $product = Product::factory()->for($this->nursery)->create(['stock_quantity' => 3]);

        $this->patchJson("/api/v1/manager/products/{$product->id}/stock", ['stock_quantity' => 25, 'note' => 'New shipment'])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 25);

        $this->patchJson("/api/v1/manager/products/{$product->id}/stock", ['stock_quantity' => -1])
            ->assertStatus(422);
    }

    // ---------------- الحذف ----------------

    public function test_unused_product_is_deleted(): void
    {
        $product = Product::factory()->for($this->nursery)->create();

        $this->deleteJson("/api/v1/manager/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_with_orders_is_hidden_instead_of_deleted(): void
    {
        $product = Product::factory()->for($this->nursery)->create();
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'nursery_id' => $this->nursery->id,
            'receive_type' => 'pickup',
            'products_total' => 10000,
            'total_price' => 10000,
        ]);
        $order->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10000]);

        $this->deleteJson("/api/v1/manager/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.deleted', false)
            ->assertJsonPath('data.hidden', true);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
    }

    // ---------------- الصور ----------------

    public function test_manager_can_upload_product_image_and_old_image_is_removed(): void
    {
        Storage::fake('public');
        $product = Product::factory()->for($this->nursery)->create();

        $firstPath = $this->postJson("/api/v1/manager/products/{$product->id}/image", [
            'image' => UploadedFile::fake()->create('plant.jpg', 300, 'image/jpeg'),
        ])->assertOk()->json('data.image_url');

        $this->assertNotNull($firstPath);
        $oldPath = $product->fresh()->image_path;
        Storage::disk('public')->assertExists($oldPath);

        $this->postJson("/api/v1/manager/products/{$product->id}/image", [
            'image' => UploadedFile::fake()->create('plant2.png', 300, 'image/png'),
        ])->assertOk();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($product->fresh()->image_path);
    }

    public function test_image_upload_rejects_wrong_type_and_large_files(): void
    {
        Storage::fake('public');
        $product = Product::factory()->for($this->nursery)->create();

        $this->postJson("/api/v1/manager/products/{$product->id}/image", [
            'image' => UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors(['image']);

        $this->postJson("/api/v1/manager/products/{$product->id}/image", [
            'image' => UploadedFile::fake()->create('huge.jpg', 6000, 'image/jpeg'),
        ])->assertStatus(422)->assertJsonValidationErrors(['image']);

        $this->assertNull($product->fresh()->image_path);
    }

    // ---------------- فصل المشاتل ----------------

    public function test_manager_cannot_access_another_nurserys_product(): void
    {
        Storage::fake('public');
        $foreign = Product::factory()->create(['price' => 9000]);

        $this->getJson("/api/v1/manager/products/{$foreign->id}")->assertNotFound();
        $this->putJson("/api/v1/manager/products/{$foreign->id}", ['price' => 1])->assertNotFound();
        $this->patchJson("/api/v1/manager/products/{$foreign->id}/stock", ['stock_quantity' => 0])->assertNotFound();
        $this->postJson("/api/v1/manager/products/{$foreign->id}/image", [
            'image' => UploadedFile::fake()->create('x.jpg', 10, 'image/jpeg'),
        ])->assertNotFound();
        $this->deleteJson("/api/v1/manager/products/{$foreign->id}")->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $foreign->id, 'price' => 9000, 'is_active' => true]);
    }
}
