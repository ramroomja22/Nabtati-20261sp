<?php

namespace Tests\Feature\Admin;

use App\Models\PlantType;
use App\Models\Product;
use App\Models\SoilType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Use Case: Manage Product Data (الموسوعة) + عرضها للجميع
 */
class ManageProductDataTest extends TestCase
{
    use RefreshDatabase;

    private function plantPayload(array $overrides = []): array
    {
        return array_merge([
            'common_name' => 'الصبار',
            'scientific_name' => 'Cactaceae',
            'description' => 'نبات عصاري.',
            'watering_info' => 'قليلة.',
            'light_info' => 'قوية.',
            'temperature_info' => '15-30',
            'humidity_info' => 'منخفضة.',
            'fertilizing_info' => 'نادراً.',
            'suitable_soil_info' => 'رملية.',
            'light_level' => 'bright',
            'space_size' => 'small',
            'care_level' => 'easy',
        ], $overrides);
    }

    // ---------------- القراءة العامة ----------------

    public function test_guest_can_list_and_filter_plant_types(): void
    {
        PlantType::factory()->create(['light_level' => 'low']);
        PlantType::factory()->count(2)->create(['light_level' => 'bright']);

        $this->getJson('/api/v1/plant-types')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'common_name', 'care' => ['watering', 'light'], 'light_level']], 'meta']);

        $this->getJson('/api/v1/plant-types?light_level=low')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/plant-types?light_level=dark')->assertStatus(422);
    }

    public function test_guest_can_view_plant_and_soil_type(): void
    {
        $plant = PlantType::factory()->create();
        $soil = SoilType::factory()->create();

        $this->getJson("/api/v1/plant-types/{$plant->id}")->assertOk()->assertJsonPath('data.id', $plant->id);
        $this->getJson("/api/v1/soil-types/{$soil->id}")->assertOk()->assertJsonPath('data.name', $soil->name);
        $this->getJson('/api/v1/soil-types')->assertOk()->assertJsonCount(1, 'data');
    }

    // ---------------- إدارة أنواع النباتات ----------------

    public function test_only_admin_can_create_plant_type(): void
    {
        Sanctum::actingAs(User::factory()->nurseryManager()->create());
        $this->postJson('/api/v1/admin/plant-types', $this->plantPayload())->assertForbidden();

        $this->assertDatabaseCount('plant_types', 0);
    }

    public function test_admin_can_create_plant_type(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/plant-types', $this->plantPayload())
            ->assertCreated()
            ->assertJsonPath('data.common_name', 'الصبار')
            ->assertJsonPath('data.light_level', 'bright');

        $this->assertDatabaseHas('plant_types', ['common_name' => 'الصبار']);
    }

    public function test_create_plant_type_validates_data(): void
    {
        PlantType::factory()->create(['common_name' => 'الصبار']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/plant-types', $this->plantPayload(['light_level' => 'dark', 'description' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['common_name', 'light_level', 'description']);
    }

    public function test_admin_can_update_plant_type_partially(): void
    {
        $plant = PlantType::factory()->create(['care_level' => 'easy']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->putJson("/api/v1/admin/plant-types/{$plant->id}", ['care_level' => 'hard'])
            ->assertOk()
            ->assertJsonPath('data.care_level', 'hard')
            ->assertJsonPath('data.common_name', $plant->common_name);
    }

    public function test_admin_can_delete_unused_plant_type(): void
    {
        $plant = PlantType::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/v1/admin/plant-types/{$plant->id}")->assertOk();

        $this->assertDatabaseMissing('plant_types', ['id' => $plant->id]);
    }

    public function test_plant_type_linked_to_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/v1/admin/plant-types/{$product->plant_type_id}")
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('plant_types', ['id' => $product->plant_type_id]);
    }

    // ---------------- إدارة أنواع التربة ----------------

    public function test_admin_can_create_update_and_delete_soil_type(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $id = $this->postJson('/api/v1/admin/soil-types', [
            'name' => 'تربة طينية',
            'composition' => 'طين وسماد.',
            'properties' => 'تحتفظ بالماء.',
            'ph_range' => '6.5 - 7.5',
            'drainage_info' => 'بطيء.',
            'use_info' => 'للأشجار.',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/v1/admin/soil-types/{$id}", ['ph_range' => '7.0'])
            ->assertOk()
            ->assertJsonPath('data.ph_range', '7.0');

        $this->deleteJson("/api/v1/admin/soil-types/{$id}")->assertOk();
        $this->assertDatabaseMissing('soil_types', ['id' => $id]);
    }

    public function test_soil_type_linked_to_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->soil()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/v1/admin/soil-types/{$product->soil_type_id}")->assertStatus(409);
    }
}
