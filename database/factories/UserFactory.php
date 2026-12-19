<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * يُنشئ مستخدمين وهميين للاختبارات والبيانات التجريبية.
 * كلمة المرور الافتراضية لكل مستخدم وهمي: password
 *
 * @extends Factory<User>
 */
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

    /** مسؤول مشتل */
    public function nurseryManager(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => RoleName::NurseryManager->value])->id,
        ]);
    }

    /** مدير نظام */
    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => RoleName::Admin->value])->id,
        ]);
    }

    /** حساب معطّل */
    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
