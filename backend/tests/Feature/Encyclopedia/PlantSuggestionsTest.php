<?php

namespace Tests\Feature\Encyclopedia;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\SpaceSize;
use App\Models\PlantType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_plants_are_ranked_by_how_well_they_match(): void
    {
        $perfect = PlantType::factory()->create(['light_level' => LightLevel::Low, 'space_size' => SpaceSize::Small, 'care_level' => CareLevel::Easy]);
        $partial = PlantType::factory()->create(['light_level' => LightLevel::Low, 'space_size' => SpaceSize::Large, 'care_level' => CareLevel::Hard]);
        PlantType::factory()->create(['light_level' => LightLevel::Bright, 'space_size' => SpaceSize::Large, 'care_level' => CareLevel::Hard]);

        $this->getJson('/api/v1/plant-types/suggestions?light_level=low&space_size=small&care_level=easy')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $perfect->id)
            ->assertJsonPath('data.0.match_score', 3)
            ->assertJsonPath('data.1.id', $partial->id)
            ->assertJsonPath('data.1.match_score', 1);
    }

    public function test_at_least_one_condition_is_required(): void
    {
        $this->getJson('/api/v1/plant-types/suggestions')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['light_level']);

        $this->getJson('/api/v1/plant-types/suggestions?light_level=dark')
            ->assertStatus(422);
    }
}
