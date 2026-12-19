<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * حساب مدير النظام الأول.
 * البريد وكلمة المرور تُقرأ من ملف .env (ولا تُكتب داخل الكود).
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('name', RoleName::Admin->value)->firstOrFail();

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@nabtati.test')],
            [
                'name' => env('ADMIN_NAME', 'System Admin'),
                'password_hash' => env('ADMIN_PASSWORD', 'Admin@12345'),
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]
        );
    }
}
