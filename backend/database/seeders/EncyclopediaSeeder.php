<?php

namespace Database\Seeders;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\SpaceSize;
use App\Models\PlantType;
use App\Models\SoilType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EncyclopediaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->plants() as $plant) {
            $plantType = PlantType::updateOrCreate(['common_name' => $plant['common_name']], $plant);
            $this->attachImage($plantType, 'plant-types');
        }

        foreach ($this->soils() as $soil) {
            $soilType = SoilType::updateOrCreate(['name' => $soil['name']], $soil);
            $this->attachImage($soilType, 'soil-types');
        }
    }

    private function attachImage(Model $type, string $folder): void
    {
        $name = Str::slug($type->scientific_name);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            $path = database_path("seeders/images/{$folder}/{$name}.{$extension}");

            if (file_exists($path)) {
                $type->update([
                    'image_path' => Storage::disk('public')->putFileAs($folder, new File($path), "{$name}.{$extension}"),
                ]);

                return;
            }
        }
    }

    private function plants(): array
    {
        $rows = [
            ['البوتس', 'Epipremnum aureum',
                'نبات متسلق داخلي سهل العناية بأوراق خضراء على شكل قلب.',
                'عندما تجف الطبقة العليا من التربة، تقريباً مرة أسبوعياً.',
                'يتحمل الإضاءة الضعيفة ويفضّل الضوء غير المباشر.',
                'بين 18 و 29 درجة مئوية.', 'رطوبة متوسطة.',
                'سماد سائل متوازن مرة شهرياً في الربيع والصيف.',
                'تربة جيدة التصريف غنية بالمادة العضوية.',
                LightLevel::Low, SpaceSize::Small, CareLevel::Easy],

            ['جلد النمر (سنسيفيريا)', 'Dracaena trifasciata',
                'نبات داخلي قوي بأوراق قائمة، يتحمل الإهمال وقلة الماء.',
                'قليلة، كل 2 إلى 3 أسابيع، وأقل في الشتاء.',
                'يتحمل الإضاءة الضعيفة والقوية.',
                'بين 15 و 30 درجة مئوية.', 'رطوبة منخفضة إلى متوسطة.',
                'سماد مخفف مرة كل شهرين في موسم النمو.',
                'تربة صبارية سريعة التصريف.',
                LightLevel::Low, SpaceSize::Small, CareLevel::Easy],

            ['الصبار الألوفيرا', 'Aloe vera',
                'نبات عصاري يخزن الماء في أوراقه السميكة.',
                'سقاية عميقة عند جفاف التربة تماماً، كل 2 إلى 3 أسابيع.',
                'يحتاج إضاءة قوية وشمساً غير مباشرة.',
                'بين 13 و 27 درجة مئوية.', 'رطوبة منخفضة.',
                'سماد مخفف مرة أو مرتين في السنة.',
                'تربة رملية سريعة التصريف.',
                LightLevel::Bright, SpaceSize::Small, CareLevel::Easy],

            ['زنبق السلام', 'Spathiphyllum wallisii',
                'نبات داخلي بأزهار بيضاء وأوراق لامعة، يُظهر حاجته للماء بتدلي أوراقه.',
                'مرة أسبوعياً مع الحفاظ على رطوبة خفيفة للتربة.',
                'إضاءة ضعيفة إلى متوسطة، بعيداً عن الشمس المباشرة.',
                'بين 18 و 27 درجة مئوية.', 'رطوبة متوسطة إلى عالية.',
                'سماد سائل مخفف كل 6 أسابيع.',
                'تربة نباتات داخلية غنية وجيدة التصريف.',
                LightLevel::Low, SpaceSize::Small, CareLevel::Easy],

            ['المونستيرا', 'Monstera deliciosa',
                'نبات داخلي كبير بأوراق مشقوقة مميزة.',
                'عندما يجف نصف التربة العلوي، كل 1 إلى 2 أسبوع.',
                'إضاءة متوسطة غير مباشرة.',
                'بين 18 و 30 درجة مئوية.', 'رطوبة متوسطة إلى عالية.',
                'سماد متوازن مرة شهرياً في موسم النمو.',
                'تربة خفيفة غنية بالمادة العضوية.',
                LightLevel::Medium, SpaceSize::Large, CareLevel::Medium],

            ['فيكس المطاط', 'Ficus elastica',
                'شجيرة داخلية بأوراق سميكة لامعة.',
                'عندما تجف الطبقة العليا من التربة.',
                'إضاءة متوسطة إلى قوية غير مباشرة.',
                'بين 16 و 29 درجة مئوية.', 'رطوبة متوسطة.',
                'سماد متوازن مرة شهرياً في الربيع والصيف.',
                'تربة جيدة التصريف.',
                LightLevel::Medium, SpaceSize::Medium, CareLevel::Medium],

            ['نخيل الأريكا', 'Dypsis lutescens',
                'نخيل داخلي بسعف ريشي يضيف لمسة استوائية.',
                'منتظمة مع الحفاظ على رطوبة التربة دون إغراق.',
                'إضاءة متوسطة إلى قوية غير مباشرة.',
                'بين 18 و 27 درجة مئوية.', 'رطوبة متوسطة إلى عالية.',
                'سماد خاص بالنخيل كل شهرين.',
                'تربة خفيفة جيدة التصريف.',
                LightLevel::Medium, SpaceSize::Large, CareLevel::Medium],

            ['الياسمين', 'Jasminum officinale',
                'نبات متسلق عطري بأزهار بيضاء، يناسب الشرفات والحدائق.',
                'منتظمة تحافظ على رطوبة التربة دون إغراق.',
                'يحتاج شمساً مباشرة عدة ساعات يومياً.',
                'بين 15 و 30 درجة مئوية.', 'رطوبة متوسطة.',
                'سماد غني بالبوتاسيوم كل أسبوعين في فترة الإزهار.',
                'تربة طينية خفيفة جيدة التصريف.',
                LightLevel::Bright, SpaceSize::Large, CareLevel::Medium],

            ['الورد الجوري', 'Rosa damascena',
                'شجيرة مزهرة عطرية تحتاج عناية منتظمة.',
                'سقاية عميقة مرتين أسبوعياً، وأكثر في الصيف.',
                'يحتاج 6 ساعات شمس مباشرة يومياً على الأقل.',
                'بين 15 و 28 درجة مئوية.', 'رطوبة متوسطة مع تهوية جيدة.',
                'سماد خاص بالورد كل 3 إلى 4 أسابيع في موسم النمو.',
                'تربة طينية غنية بالمادة العضوية.',
                LightLevel::Bright, SpaceSize::Medium, CareLevel::Hard],

            ['الغاردينيا', 'Gardenia jasminoides',
                'شجيرة بأزهار بيضاء عطرية، حساسة لتغير الظروف.',
                'منتظمة بماء غير كلسي مع الحفاظ على رطوبة التربة.',
                'إضاءة قوية غير مباشرة أو شمس الصباح.',
                'بين 16 و 24 درجة مئوية.', 'رطوبة عالية.',
                'سماد للنباتات المحبة للحموضة كل شهر.',
                'تربة حمضية غنية بالمادة العضوية.',
                LightLevel::Bright, SpaceSize::Medium, CareLevel::Hard],

            ['اللافندر', 'Lavandula angustifolia',
                'نبات عطري بأزهار بنفسجية، يتحمل الجفاف.',
                'قليلة، عند جفاف التربة تماماً.',
                'شمس مباشرة 6 ساعات يومياً على الأقل.',
                'بين 15 و 30 درجة مئوية.', 'رطوبة منخفضة.',
                'لا يحتاج تسميداً كثيراً، مرة في الربيع.',
                'تربة رملية فقيرة جيدة التصريف.',
                LightLevel::Bright, SpaceSize::Small, CareLevel::Easy],

            ['الريحان', 'Ocimum basilicum',
                'نبات عطري يُزرع في الأصص أو الحديقة ويُستخدم في الطبخ.',
                'منتظمة تحافظ على رطوبة التربة.',
                'يحتاج إضاءة قوية وشمساً 6 ساعات يومياً.',
                'بين 20 و 30 درجة مئوية.', 'رطوبة متوسطة.',
                'سماد عضوي خفيف كل 4 أسابيع.',
                'تربة خفيفة جيدة التصريف.',
                LightLevel::Bright, SpaceSize::Small, CareLevel::Easy],

            ['النعناع', 'Mentha spicata',
                'نبات عطري سريع الانتشار، يُفضّل زرعه في أصيص.',
                'منتظمة، يحب التربة الرطبة.',
                'إضاءة متوسطة إلى قوية.',
                'بين 15 و 27 درجة مئوية.', 'رطوبة متوسطة.',
                'سماد خفيف مرة شهرياً.',
                'تربة غنية رطبة.',
                LightLevel::Medium, SpaceSize::Small, CareLevel::Easy],

            ['البندورة', 'Solanum lycopersicum',
                'نبات خضري يُزرع في الحديقة أو أصص كبيرة لإنتاج الثمار.',
                'منتظمة وعميقة، مع تجنب تبليل الأوراق.',
                'شمس مباشرة 6 إلى 8 ساعات يومياً.',
                'بين 18 و 30 درجة مئوية.', 'رطوبة متوسطة.',
                'سماد غني بالبوتاسيوم عند بداية الإثمار.',
                'تربة غنية جيدة التصريف.',
                LightLevel::Bright, SpaceSize::Medium, CareLevel::Medium],

            ['دوار الشمس', 'Helianthus annuus',
                'نبات مزهر بأزهار صفراء كبيرة تتجه نحو الشمس، يُزرع من البذور بسهولة.',
                'سقاية عميقة مرة أو مرتين أسبوعياً، مع زيادتها في الحر.',
                'يحتاج شمساً مباشرة 6 ساعات يومياً على الأقل.',
                'بين 18 و 30 درجة مئوية.', 'رطوبة منخفضة إلى متوسطة.',
                'سماد متوازن مرة شهرياً قبل الإزهار.',
                'تربة جيدة التصريف، ويتحمل التربة الفقيرة.',
                LightLevel::Bright, SpaceSize::Large, CareLevel::Easy],

            ['البتونيا', 'Petunia hybrida',
                'نبات مزهر بألوان كثيرة، مناسب للأصص والشرفات والأحواض المعلقة.',
                'عندما يجف سطح التربة، تقريباً كل يومين في الصيف.',
                'شمس مباشرة أو إضاءة قوية لإزهار غزير.',
                'بين 15 و 28 درجة مئوية.', 'رطوبة متوسطة.',
                'سماد سائل للنباتات المزهرة كل أسبوعين.',
                'تربة خفيفة غنية جيدة التصريف.',
                LightLevel::Bright, SpaceSize::Small, CareLevel::Medium],

            ['الفل العربي', 'Jasminum sambac',
                'نوع من الياسمين بأزهار بيضاء كثيفة الرائحة، يزهر معظم أيام الصيف ويناسب الأصص.',
                'مرتين أسبوعياً في الصيف مع الحفاظ على رطوبة خفيفة، وأقل في الشتاء.',
                'شمس مباشرة صباحاً أو إضاءة قوية طوال اليوم.',
                'بين 18 و 32 درجة مئوية، ولا يتحمل الصقيع.', 'رطوبة متوسطة إلى عالية.',
                'سماد للنباتات المزهرة كل أسبوعين في موسم النمو.',
                'تربة غنية جيدة التصريف مع قليل من الحموضة.',
                LightLevel::Bright, SpaceSize::Medium, CareLevel::Medium],
        ];

        $keys = ['common_name', 'scientific_name', 'description', 'watering_info', 'light_info',
            'temperature_info', 'humidity_info', 'fertilizing_info', 'suitable_soil_info',
            'light_level', 'space_size', 'care_level'];

        return array_map(fn (array $row) => array_combine($keys, $row), $rows);
    }

    private function soils(): array
    {
        return [
            [
                'name' => 'تربة زراعية عامة',
                'scientific_name' => 'Potting mix',
                'composition' => 'خليط من البيتموس والكومبوست والبيرلايت.',
                'properties' => 'متوازنة، تحتفظ بالرطوبة وتسمح بالتهوية.',
                'ph_range' => '6.0 - 7.0',
                'drainage_info' => 'تصريف متوسط إلى جيد.',
                'use_info' => 'مناسبة لمعظم نباتات الأصص الداخلية والخارجية.',
            ],
            [
                'name' => 'تربة الصبار والعصاريات',
                'scientific_name' => 'Cactus mix',
                'composition' => 'رمل خشن وبيرلايت مع نسبة قليلة من المادة العضوية.',
                'properties' => 'خفيفة جداً، لا تحتفظ بالماء طويلاً.',
                'ph_range' => '6.0 - 7.5',
                'drainage_info' => 'تصريف سريع جداً.',
                'use_info' => 'للصبار والعصاريات والنباتات التي تكره الرطوبة الزائدة.',
            ],
            [
                'name' => 'تربة إنبات البذور',
                'scientific_name' => 'Seed starting mix',
                'composition' => 'بيتموس ناعم وفيرميكوليت.',
                'properties' => 'ناعمة ومعقمة، تحافظ على رطوبة ثابتة.',
                'ph_range' => '5.5 - 6.5',
                'drainage_info' => 'تصريف جيد مع احتفاظ بالرطوبة.',
                'use_info' => 'لإنبات البذور والشتلات الصغيرة.',
            ],
            [
                'name' => 'تربة النباتات الداخلية',
                'scientific_name' => 'Indoor plant mix',
                'composition' => 'بيتموس وألياف جوز الهند وبيرلايت وسماد بطيء التحلل.',
                'properties' => 'خفيفة ومهواة، تحتفظ برطوبة معتدلة.',
                'ph_range' => '5.8 - 6.8',
                'drainage_info' => 'تصريف جيد.',
                'use_info' => 'للنباتات الداخلية الاستوائية مثل البوتس والمونستيرا وزنبق السلام.',
            ],
            [
                'name' => 'تربة الورود العضوية',
                'scientific_name' => 'Organic rose soil',
                'composition' => 'تربة طينية خفيفة مع كومبوست وسماد عضوي.',
                'properties' => 'غنية بالعناصر الغذائية، تحتفظ بالرطوبة جيداً.',
                'ph_range' => '6.0 - 6.5',
                'drainage_info' => 'تصريف متوسط.',
                'use_info' => 'للورود والشجيرات المزهرة مثل الغاردينيا والياسمين.',
            ],
        ];
    }
}
