<?php

namespace Database\Seeders;

use App\Enums\CareStatus;
use App\Enums\CareType;
use App\Enums\NotificationType;
use App\Enums\ProductType;
use App\Enums\RoleName;
use App\Enums\SpecialRequestStatus;
use App\Enums\SpecialRequestType;
use App\Enums\StoreStatus;
use App\Models\Category;
use App\Models\Nursery;
use App\Models\PlantType;
use App\Models\Product;
use App\Models\Role;
use App\Models\SoilType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    private const PASSWORD = 'password';

    private const CATEGORIES = [
        'indoor' => 'نباتات داخلية',
        'outdoor' => 'نباتات خارجية',
        'seeds' => 'بذور',
        'soil' => 'تربة',
    ];

    private const SEED_DETAILS = [
        'الريحان' => ['الربيع وبداية الصيف', 7, 'تُزرع على عمق نصف سنتيمتر وتُرطّب التربة باستمرار.', 'حرارة دافئة وإضاءة جيدة، مع تجنب إغراق التربة.'],
        'البندورة' => ['نهاية الشتاء والربيع', 8, 'تُزرع في صواني إنبات على عمق نصف سنتيمتر، وتُنقل للأرض بعد 6 أسابيع.', 'حرارة بين 20 و 25 درجة، وإضاءة قوية بعد الإنبات.'],
        'النعناع' => ['الربيع', 12, 'تُنثر البذور على سطح التربة وتُضغط بخفة دون تغطيتها.', 'رطوبة مستمرة وإضاءة غير مباشرة حتى الإنبات.'],
        'دوار الشمس' => ['الربيع', 8, 'تُزرع على عمق 2 سنتيمتر بمسافات 40 سنتيمتراً في مكان مشمس.', 'رطوبة معتدلة وشمس مباشرة، دون إغراق التربة.'],
        'البتونيا' => ['نهاية الشتاء والربيع', 10, 'تُنثر البذور الناعمة على سطح التربة دون تغطيتها لأنها تحتاج الضوء لتنبت.', 'حرارة دافئة بين 22 و 25 درجة مع رش خفيف للماء.'],
    ];

    public function run(): void
    {
        $this->createCustomer();

        $variants = [];

        foreach ($this->nurseries() as $data) {
            $nursery = $this->createNursery($data);

            $categories = [];
            foreach (self::CATEGORIES as $key => $name) {
                $categories[$key] = Category::firstOrCreate(['nursery_id' => $nursery->id, 'name' => $name]);
            }

            foreach ($data['products'] as $product) {
                $this->createProduct($nursery, $categories, $product);
            }

            $variants[] = [$nursery, $categories, $data['variants'] ?? []];
        }

        foreach ($variants as [$nursery, $categories, $products]) {
            foreach ($products as $product) {
                $this->createProduct($nursery, $categories, $product);
            }
        }

        $this->createSampleNotifications();
        $this->useEncyclopediaImages();
        $this->createSampleGarden();
        $this->createSampleSpecialRequest();
    }

    private function createSampleSpecialRequest(): void
    {
        $customer = User::where('email', 'customer@nabtati.test')->firstOrFail();
        $nursery = Nursery::whereHas('manager', fn ($q) => $q->where('email', 'manager1@nabtati.test'))->firstOrFail();

        $customer->specialRequests()->firstOrCreate(
            ['nursery_id' => $nursery->id, 'request_type' => SpecialRequestType::GardenLandscaping],
            [
                'details' => 'تنسيق حديقة منزلية بمساحة 40 متراً مع زراعة ورود وعشب طبيعي.',
                'location_address' => 'دمشق - المزة - شارع الجلاء',
                'location_latitude' => 33.513800,
                'location_longitude' => 36.276500,
                'required_date' => today()->addDays(14)->toDateString(),
                'status' => SpecialRequestStatus::Submitted,
            ]
        );
    }

    private function useEncyclopediaImages(): void
    {
        Product::whereNull('image_path')->with(['plantType', 'soilType'])->each(function (Product $product) {
            $image = $this->storeImage('products', $product->name) ?? $this->typeImage($product);

            if ($image) {
                $product->update(['image_path' => $image]);
            }
        });
    }

    private function typeImage(Product $product): ?string
    {
        if ($product->product_type === ProductType::Seeds && $product->plantType) {
            $seedImage = $this->storeImage('seeds', Str::slug($product->plantType->scientific_name));

            if ($seedImage) {
                return $seedImage;
            }
        }

        return $product->plantType?->image_path ?? $product->soilType?->image_path;
    }

    private function storeImage(string $folder, string $name): ?string
    {
        $wanted = $this->imageKey($name);

        foreach (glob(database_path("seeders/images/{$folder}/*")) as $path) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) || $this->imageKey(pathinfo($path, PATHINFO_FILENAME)) !== $wanted) {
                continue;
            }

            $fileName = $folder === 'products' ? Str::uuid().".{$extension}" : "{$name}.{$extension}";

            return Storage::disk('public')->putFileAs($folder, new File($path), $fileName);
        }

        return null;
    }

    private function imageKey(string $name): string
    {
        $name = str_replace(['أ', 'إ', 'آ', 'ة', 'ى', '-', '_'], ['ا', 'ا', 'ا', 'ه', 'ي', ' ', ' '], mb_strtolower($name));

        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    private function createSampleGarden(): void
    {
        $customer = User::where('email', 'customer@nabtati.test')->firstOrFail();

        $plants = [
            ['البوتس', 'بوتس الصالون', [[CareType::Watering, 7, 2], [CareType::Fertilizing, 30, 10]]],
            ['الريحان', 'ريحان البلكون', [[CareType::Watering, 2, 0]]],
            ['المونستيرا', 'مونستيرا غرفة النوم', [[CareType::Watering, 5, -1]]],
        ];

        foreach ($plants as [$typeName, $nickname, $reminders]) {
            $plant = $customer->userPlants()->firstOrCreate(
                ['nickname' => $nickname],
                ['plant_type_id' => PlantType::where('common_name', $typeName)->value('id')]
            );

            foreach ($reminders as [$careType, $interval, $dueInDays]) {
                $plant->careReminders()->updateOrCreate(
                    ['care_type' => $careType],
                    [
                        'interval_days' => $interval,
                        'next_date' => today()->addDays($dueInDays)->toDateString(),
                        'status' => CareStatus::Active,
                    ]
                );
            }
        }
    }

    private function createSampleNotifications(): void
    {
        $samples = [
            'customer@nabtati.test' => ['أهلاً بك في نبتتي! تصفّح المشاتل واطلب نباتاتك المفضلة.', 'نصيحة: سجّل نباتاتك في حديقتك الشخصية لتصلك تذكيرات السقاية.'],
            'manager1@nabtati.test' => ['تم تفعيل مشتلك، وأصبح ظاهراً للعملاء.'],
        ];

        foreach ($samples as $email => $messages) {
            $user = User::where('email', $email)->first();

            foreach ($messages as $message) {
                $user?->notifications()->firstOrCreate(
                    ['message' => $message],
                    ['type' => NotificationType::General, 'is_read' => false]
                );
            }
        }
    }

    private function createCustomer(): void
    {
        $role = Role::where('name', RoleName::Customer->value)->firstOrFail();

        User::updateOrCreate(
            ['email' => 'customer@nabtati.test'],
            [
                'name' => 'سارة العميلة',
                'password_hash' => self::PASSWORD,
                'phone' => '0933000001',
                'role_id' => $role->id,
                'is_active' => true,
                'default_latitude' => 33.513800,
                'default_longitude' => 36.276500,
                'default_delivery_address' => 'دمشق - المزة - شارع الجلاء',
            ]
        );
    }

    private function createNursery(array $data): Nursery
    {
        $role = Role::where('name', RoleName::NurseryManager->value)->firstOrFail();

        $manager = User::updateOrCreate(
            ['email' => $data['manager_email']],
            [
                'name' => $data['manager_name'],
                'password_hash' => self::PASSWORD,
                'phone' => $data['nursery']['phone'],
                'role_id' => $role->id,
                'is_active' => $data['active'],
            ]
        );

        return Nursery::updateOrCreate(['manager_id' => $manager->id], $data['nursery']);
    }

    private function createProduct(Nursery $nursery, array $categories, array $p): void
    {
        [$categoryKey, $type, $name, $price, $stock, $plantName, $soilName, $packageAmount, $packageUnit, $isActive] = $p + [9 => true];

        $plantType = $plantName ? PlantType::where('common_name', $plantName)->firstOrFail() : null;
        $soilType = $soilName ? SoilType::where('name', $soilName)->firstOrFail() : null;

        $product = Product::updateOrCreate(
            ['nursery_id' => $nursery->id, 'name' => $name],
            [
                'category_id' => $categories[$categoryKey]->id,
                'product_type' => $type,
                'plant_type_id' => $plantType?->id,
                'soil_type_id' => $soilType?->id,
                'description' => $this->description($type, $name, $plantType, $soilType),
                'price' => $price,
                'stock_quantity' => $stock,
                'package_amount' => $packageAmount,
                'package_unit' => $packageUnit,
                'is_active' => $isActive,
            ]
        );

        if ($type === ProductType::Seeds && $plantType && isset(self::SEED_DETAILS[$plantName])) {
            [$season, $days, $sowing, $care] = self::SEED_DETAILS[$plantName];

            $product->seedDetail()->updateOrCreate([], [
                'germination_soil_id' => SoilType::where('name', 'تربة إنبات البذور')->value('id'),
                'sowing_instructions' => $sowing,
                'planting_season' => $season,
                'germination_days' => $days,
                'germination_care' => $care,
            ]);
        }
    }

    private function description(ProductType $type, string $name, ?PlantType $plant, ?SoilType $soil): string
    {
        return match ($type) {
            ProductType::Plant => $name.'. '.$plant?->description,
            ProductType::Seeds => 'عبوة '.$name.' للزراعة المنزلية.',
            ProductType::Soil => $name.'. '.$soil?->use_info,
        };
    }

    private function nurseries(): array
    {
        $P = ProductType::Plant;
        $S = ProductType::Seeds;
        $T = ProductType::Soil;

        return [
            [
                'manager_email' => 'manager1@nabtati.test',
                'manager_name' => 'أحمد - مشتل الياسمين',
                'active' => true,
                'nursery' => [
                    'name' => 'مشتل الياسمين',
                    'address' => 'دمشق - المزة - أوتوستراد المزة',
                    'latitude' => 33.503000, 'longitude' => 36.255000,
                    'phone' => '0944000001',
                    'store_status' => StoreStatus::Open,
                    'delivery_service_available' => true, 'delivery_base_fee' => 5000, 'delivery_fee_per_km' => 1000,
                    'arrangement_service_available' => true, 'arrangement_fee' => 15000,
                    'wallet_name' => 'Syriatel Cash', 'wallet_account' => '0944000001',
                ],
                'products' => [
                    ['indoor', $P, 'بوتس أخضر - أصيص متوسط', 25000, 20, 'البوتس', null, null, null],
                    ['indoor', $P, 'سنسيفيريا - أصيص كبير', 45000, 8, 'جلد النمر (سنسيفيريا)', null, null, null],
                    ['indoor', $P, 'زنبق السلام', 30000, 12, 'زنبق السلام', null, null, null],
                    ['indoor', $P, 'مونستيرا', 55000, 6, 'المونستيرا', null, null, null],
                    ['outdoor', $P, 'ياسمين بلدي', 30000, 15, 'الياسمين', null, null, null],
                    ['outdoor', $P, 'ورد جوري دمشقي', 35000, 0, 'الورد الجوري', null, null, null],
                    ['seeds', $S, 'بذور ريحان', 5000, 100, 'الريحان', null, 5, 'g'],
                    ['seeds', $S, 'بذور بندورة', 6000, 80, 'البندورة', null, 3, 'g'],
                    ['soil', $T, 'تربة زراعية عامة 10 لتر', 12000, 50, null, 'تربة زراعية عامة', 10, 'L'],
                    ['soil', $T, 'تربة إنبات بذور 5 لتر', 8000, 40, null, 'تربة إنبات البذور', 5, 'L'],
                ],
                'variants' => [
                    ['outdoor', $P, 'فل عربي', 32000, 12, 'الفل العربي', null, null, null],
                ],
            ],
            [
                'manager_email' => 'manager2@nabtati.test',
                'manager_name' => 'ليلى - مشتل الربيع',
                'active' => true,
                'nursery' => [
                    'name' => 'مشتل الربيع',
                    'address' => 'دمشق - كفرسوسة',
                    'latitude' => 33.498000, 'longitude' => 36.277000,
                    'phone' => '0955000002',
                    'store_status' => StoreStatus::Open,
                    'delivery_service_available' => true, 'delivery_base_fee' => 4000, 'delivery_fee_per_km' => 1500,
                    'arrangement_service_available' => false, 'arrangement_fee' => 0,
                    'wallet_name' => 'MTN Cash', 'wallet_account' => '0955000002',
                ],
                'products' => [
                    ['indoor', $P, 'صبار ألوفيرا', 18000, 30, 'الصبار الألوفيرا', null, null, null],
                    ['indoor', $P, 'بوتس معلّق', 28000, 12, 'البوتس', null, null, null],
                    ['indoor', $P, 'فيكس مطاط', 40000, 10, 'فيكس المطاط', null, null, null],
                    ['indoor', $P, 'نخيل أريكا', 60000, 5, 'نخيل الأريكا', null, null, null],
                    ['outdoor', $P, 'لافندر', 22000, 18, 'اللافندر', null, null, null],
                    ['indoor', $P, 'سنسيفيريا صغيرة', 20000, 5, 'جلد النمر (سنسيفيريا)', null, null, null, false],
                    ['seeds', $S, 'بذور نعناع', 5000, 90, 'النعناع', null, 2, 'g'],
                    ['seeds', $S, 'بذور دوار الشمس', 4000, 70, 'دوار الشمس', null, 20, 'g'],
                    ['soil', $T, 'تربة صبار 5 لتر', 9000, 40, null, 'تربة الصبار والعصاريات', 5, 'L'],
                    ['soil', $T, 'تربة نباتات داخلية 10 لتر', 14000, 35, null, 'تربة النباتات الداخلية', 10, 'L'],
                ],
                'variants' => [
                    ['indoor', $P, 'بوتس ذهبي', 26000, 14, 'البوتس', null, null, null],
                    ['indoor', $P, 'بوتس ماربل', 32000, 5, 'البوتس', null, null, null],
                    ['indoor', $P, 'بوتس نيون', 30000, 9, 'البوتس', null, null, null],
                ],
            ],
            [
                'manager_email' => 'manager3@nabtati.test',
                'manager_name' => 'رامي - مشتل الورد الدمشقي',
                'active' => true,
                'nursery' => [
                    'name' => 'مشتل الورد الدمشقي',
                    'address' => 'دمشق - القصاع',
                    'latitude' => 33.516000, 'longitude' => 36.318000,
                    'phone' => '0988000003',
                    'store_status' => StoreStatus::Open,
                    'delivery_service_available' => false, 'delivery_base_fee' => 0, 'delivery_fee_per_km' => 0,
                    'arrangement_service_available' => true, 'arrangement_fee' => 20000,
                    'wallet_name' => 'Syriatel Cash', 'wallet_account' => '0988000003',
                ],
                'products' => [
                    ['outdoor', $P, 'ورد جوري أحمر', 35000, 25, 'الورد الجوري', null, null, null],
                    ['outdoor', $P, 'ورد جوري أبيض', 38000, 10, 'الورد الجوري', null, null, null],
                    ['outdoor', $P, 'غاردينيا', 32000, 14, 'الغاردينيا', null, null, null],
                    ['outdoor', $P, 'ياسمين متسلق', 28000, 20, 'الياسمين', null, null, null],
                    ['outdoor', $P, 'لافندر أصيص صغير', 24000, 9, 'اللافندر', null, null, null],
                    ['indoor', $P, 'ريحان بأصيص', 10000, 30, 'الريحان', null, null, null],
                    ['seeds', $S, 'بذور بتونيا ملونة', 3500, 60, 'البتونيا', null, 1, 'g'],
                    ['seeds', $S, 'بذور ريحان عطري', 4500, 50, 'الريحان', null, 5, 'g'],
                    ['soil', $T, 'تربة ورود عضوية 10 لتر', 15000, 30, null, 'تربة الورود العضوية', 10, 'L'],
                    ['soil', $T, 'تربة زراعية عامة 20 لتر', 20000, 20, null, 'تربة زراعية عامة', 20, 'L'],
                ],
                'variants' => [
                    ['outdoor', $P, 'ورد جوري زهري', 38000, 6, 'الورد الجوري', null, null, null],
                    ['outdoor', $P, 'ورد جوري أصفر', 40000, 0, 'الورد الجوري', null, null, null],
                    ['outdoor', $P, 'فل عربي مزدوج', 36000, 7, 'الفل العربي', null, null, null],
                ],
            ],
            [
                'manager_email' => 'manager4@nabtati.test',
                'manager_name' => 'خالد - مشتل الزيزفون',
                'active' => false,
                'nursery' => [
                    'name' => 'مشتل الزيزفون',
                    'address' => 'دمشق - ركن الدين',
                    'latitude' => 33.530000, 'longitude' => 36.300000,
                    'phone' => '0966000004',
                    'store_status' => StoreStatus::Open,
                    'delivery_service_available' => false, 'delivery_base_fee' => 0, 'delivery_fee_per_km' => 0,
                    'arrangement_service_available' => false, 'arrangement_fee' => 0,
                    'wallet_name' => 'Syriatel Cash', 'wallet_account' => '0966000004',
                ],
                'products' => [
                    ['indoor', $P, 'بوتس صغير', 15000, 10, 'البوتس', null, null, null],
                    ['soil', $T, 'تربة عامة 5 لتر', 7000, 15, null, 'تربة زراعية عامة', 5, 'L'],
                ],
            ],
        ];
    }
}
