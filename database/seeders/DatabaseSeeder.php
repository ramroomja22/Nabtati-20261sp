<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * نقطة البداية لكل البيانات الأولية.
 * التشغيل: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // بيانات أساسية يحتاجها النظام دائماً
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
            EncyclopediaSeeder::class,
        ]);

        // بيانات تجريبية للتطوير والاختبار على Postman فقط (لا تعمل على السيرفر الحقيقي)
        if (app()->isLocal()) {
            $this->call(DemoSeeder::class);
        }
    }
}
