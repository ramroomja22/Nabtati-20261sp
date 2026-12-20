<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => static::$password ??= Hash::make('password'),
            'phone' => fake()->numerify('09########'),
            'role_id' => fn () => Role::firstOrCreate(['name' => RoleName::Customer->value])->id,
            'is_active' => true,
        ];
    }

    public function nurseryManager(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => RoleName::NurseryManager->value])->id,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => RoleName::Admin->value])->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
