<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Room;
use App\Models\Service;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensurePlaceholderImages();

        // 1. Цвета
        $colorsData = [
            ['Бежевый', 'bezhevyj', '#D6C6B2'],
            ['Серый', 'seryj', '#8A9099'],
            ['Графит', 'grafit', '#383B40'],
            ['Белый', 'belyj', '#F3F3F1'],
            ['Дуб сонома', 'dub-sonoma', '#C8A87A'],
            ['Орех', 'orekh', '#6E4C36'],
            ['Изумрудный', 'izumrudnyj', '#2E5E4E'],
            ['Глубокий синий', 'sinij', '#2B4C7E'],
        ];
        $colors = collect($colorsData)->map(function ($item, $i) {
            return Color::create([
                'name' => $item[0],
                'slug' => $item[1],
                'hex_code' => $item[2],
                'sort_order' => $i + 1,
            ]);
        });

        // 2. Материалы
        $materialsData = [
            ['Велюр', 'velyur', 'Износостойкий мебельный велюр с мягким ворсом'],
            ['Рогожка', 'rogozhka', 'Фактурная дышащая ткань повышенной прочности'],
            ['Экокожа', 'ekokozha', 'Практичная искусственная кожа, лёгкий уход'],
            ['Массив дуба', 'massiv-duba', 'Натуральный массив дуба с матовым лаком'],
            ['ЛДСП Egger', 'ldsp-egger', 'Ламинированная плита класса E1 (Австрия)'],
            ['МДФ матовый', 'mdf-matovyj', 'Крашеный МДФ с бархатистым покрытием'],
            ['Металл / Сталь', 'metall-stal', 'Порошковая окраска, устойчивая к царапинам'],
        ];
        $materials = collect($materialsData)->map(function ($item, $i) {
            return Material::create([
                'name' => $item[0],
                'slug' => $item[1],
                'description' => $item[2],
                'sort_order' => $i + 1,
            ]);
        });

        // 3. Производители
        $manufacturers = collect([
            ['Zerone Home', 'zerone-home', 'Казахстан'],
            ['Almaty Woodcraft', 'almaty-woodcraft', 'Казахстан'],
            ['Astana Comfort', 'astana-comfort', 'Казахстан'],
            ['NordLine', 'nordline', 'Россия'],
            ['Modula Studio', 'modula-studio', 'Беларусь'],
            ['EuroForm', 'euroform', 'Польша'],
        ])->map(fn ($m) => Manufacturer::create([
            'name' => $m[0],
            'slug' => $m[1],
            'country' => $m[2],
            'description' => "Мебельная фабрика {$m[0]} ({$m[2]}).",
            'is_active' => true,
        ]));

        // 4. Коллекции
        $collections = collect([
            ['Scandi Loft', 'scandi-loft', 'Скандинавская лёгкость и натуральные фактуры'],
            ['Almaty Modern', 'almaty-modern', 'Современные формы для городских квартир'],
            ['Classic Comfort', 'classic-comfort', 'Тёплая классика и максимальный уют'],
            ['Minimal Studio', 'minimal-studio', 'Лаконичная мебель без лишних деталей'],
        ])->map(fn ($c, $i) => Collection::create([
            'name' => $c[0],
            'slug' => $c[1],
            'description' => $c[2],
            'is_active' => true,
            'sort_order' => $i + 1,
        ]));

        // 5. Комнаты
        $rooms = collect([
            ['Гостиная', 'gostinaya'],
            ['Спальня', 'spalnya'],
            ['Кухня', 'kuhnya'],
            ['Детская', 'detskaya'],
            ['Кабинет', 'kabinet'],
            ['Прихожая', 'prihozhaya'],
        ])->mapWithKeys(function ($r, $i) {
            $room = Room::create([
                'name' => $r[0],
                'slug' => $r[1],
                'description' => "Мебель и решения для комнаты «{$r[0]}»",
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);

            return [$r[1] => $room];
        });

        // 6. Атрибуты
        $attributesData = [
            ['Механизм трансформации', 'transform-mechanism', 'select', null, true],
            ['Каркас', 'frame-material', 'string', null, true],
            ['Наполнитель', 'filler', 'string', null, false],
            ['Страна производства', 'country', 'string', null, true],
            ['Максимальная нагрузка', 'max-load', 'number', 'кг', false],
            ['Ящик для белья', 'storage-box', 'boolean', null, true],
        ];
        $attributes = collect($attributesData)->mapWithKeys(function ($a, $i) {
            $attr = Attribute::create([
                'name' => $a[0],
                'slug' => $a[1],
                'type' => $a[2],
                'unit' => $a[3],
                'is_filterable' => $a[4],
                'sort_order' => $i + 1,
            ]);

            return [$a[1] => $attr];
        });

        // 7. Услуги
        $services = collect([
            ['Сборка мебели', 'assembly', 'Профессиональная сборка мебели на дому в день доставки', 8000.00, 'fixed'],
            ['Подъём на этаж', 'floor-lift', 'Аккуратный подъём и занос в квартиру', 3500.00, 'fixed'],
            ['Вывоз старой мебели', 'old-furniture-removal', 'Демонтаж и утилизация старой мебели', 6000.00, 'fixed'],
        ])->map(fn ($s, $i) => Service::create([
            'name' => $s[0],
            'slug' => $s[1],
            'description' => $s[2],
            'price' => $s[3],
            'price_type' => $s[4],
            'is_active' => true,
            'sort_order' => $i + 1,
        ]));

        // 8. Категории (5 корневых + 15 дочерних = 20 категорий)
        $categoryTree = [
            [
                'name' => 'Гостиная',
                'slug' => 'gostinaya',
                'room' => 'gostinaya',
                'children' => [
                    ['Прямые диваны', 'pryamye-divany', 'sofa', 189990],
                    ['Угловые диваны', 'uglovye-divany', 'sofa', 289990],
                    ['Кресла и пуфы', 'kresla-i-pufy', 'armchair', 84990],
                    ['Журнальные столики', 'zhurnalnye-stoliki', 'table', 49990],
                    ['ТВ-тумбы', 'tv-tumby', 'cabinet', 74990],
                ],
            ],
            [
                'name' => 'Спальня',
                'slug' => 'spalnya',
                'room' => 'spalnya',
                'children' => [
                    ['Двуспальные кровати', 'dvuspalnye-krovati', 'bed', 199990],
                    ['Шкафы-купе', 'shkafy-kupe', 'wardrobe', 249990],
                    ['Прикроватные тумбы', 'prikrovatnye-tumby', 'cabinet', 39990],
                    ['Комоды', 'komody', 'cabinet', 94990],
                ],
            ],
            [
                'name' => 'Кухня и столовая',
                'slug' => 'kuhnya-i-stolovaya',
                'room' => 'kuhnya',
                'children' => [
                    ['Обеденные столы', 'obedennye-stoly', 'table', 119990],
                    ['Стулья и табуреты', 'stulya-i-taburety', 'chair', 29990],
                    ['Кухонные уголки', 'kuhonnye-ugolki', 'sofa', 139990],
                ],
            ],
            [
                'name' => 'Кабинет и офис',
                'slug' => 'kabinet',
                'room' => 'kabinet',
                'children' => [
                    ['Письменные столы', 'pismennye-stoly', 'table', 89990],
                    ['Офисные кресла', 'ofisnye-kresla', 'chair', 79990],
                ],
            ],
            [
                'name' => 'Прихожая',
                'slug' => 'prihozhaya',
                'room' => 'prihozhaya',
                'children' => [
                    ['Обувницы и банкетки', 'obuvnicy-i-banketki', 'cabinet', 54990],
                ],
            ],
        ];

        $warehouses = Warehouse::all();
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $seriesNames = [
            'Сканди', 'Берген', 'Осло', 'Милан', 'Лофт',
            'Торонто', 'Алатау', 'Нордик', 'Венеция', 'Модена',
            'Бруно', 'Асти', 'Астана', 'Лацио', 'Классик',
        ];

        $sizePresets = [
            'sofa' => [
                ['210×95 см', 210, 88, 95],
                ['235×100 см', 235, 90, 100],
                ['260×105 см', 260, 92, 105],
            ],
            'bed' => [
                ['160×200 см', 172, 105, 214],
                ['180×200 см', 192, 105, 214],
            ],
            'wardrobe' => [
                ['160×220×60 см', 160, 220, 60],
                ['200×220×60 см', 200, 220, 60],
                ['240×230×60 см', 240, 230, 60],
            ],
            'table' => [
                ['140×80×75 см', 140, 75, 80],
                ['160×90×75 см', 160, 75, 90],
                ['180×90×75 см', 180, 75, 90],
            ],
            'chair' => [
                ['48×85×54 см', 48, 85, 54],
                ['54×90×58 см', 54, 90, 58],
            ],
            'armchair' => [
                ['82×86×85 см', 82, 86, 85],
                ['92×90×90 см', 92, 90, 90],
            ],
            'cabinet' => [
                ['100×80×45 см', 100, 80, 45],
                ['140×85×45 см', 140, 85, 45],
            ],
        ];

        $mechanisms = ['Еврокнижка', 'Тик-так (Пантограф)', 'Дельфин', 'Без механизма'];
        $frames = ['Массив сосны + фанера', 'Металлокаркас', 'ЛДСП Egger 18 мм', 'Массив берёзы'];
        $fillers = ['Независимый пружинный блок + ППУ', 'Высокоэластичный ППУ', 'ППУ повышенной жёсткости'];

        $productCounter = 0;

        foreach ($categoryTree as $rootIndex => $rootData) {
            $root = Category::create([
                'parent_id' => null,
                'name' => $rootData['name'],
                'slug' => $rootData['slug'],
                'description' => "Раздел «{$rootData['name']}» — качественная мебель для вашего дома.",
                'sort_order' => $rootIndex + 1,
                'is_active' => true,
                'meta_title' => "{$rootData['name']} — купить мебель в MebelShop",
            ]);

            $room = $rooms->get($rootData['room']);

            foreach ($rootData['children'] as $childIndex => [$childName, $childSlug, $kind, $basePrice]) {
                $child = Category::create([
                    'parent_id' => $root->id,
                    'name' => $childName,
                    'slug' => $childSlug,
                    'description' => "{$childName} с доставкой по Казахстану.",
                    'sort_order' => $childIndex + 1,
                    'is_active' => true,
                    'meta_title' => "{$childName} — каталог MebelShop",
                ]);

                // Привязываем атрибуты к дочерней категории
                $child->attributes()->attach([
                    $attributes['transform-mechanism']->id => ['is_filterable' => in_array($kind, ['sofa', 'bed']), 'is_required' => false, 'sort_order' => 1],
                    $attributes['frame-material']->id => ['is_filterable' => true, 'is_required' => true, 'sort_order' => 2],
                    $attributes['country']->id => ['is_filterable' => true, 'is_required' => false, 'sort_order' => 3],
                    $attributes['storage-box']->id => ['is_filterable' => in_array($kind, ['sofa', 'bed']), 'is_required' => false, 'sort_order' => 4],
                ]);

                // По 4-5 товаров в каждой из 15 подкатегорий => 64 товара всего
                $perCategory = $childIndex === 0 ? 5 : 4;

                for ($i = 0; $i < $perCategory; $i++) {
                    $productCounter++;
                    $series = $seriesNames[($productCounter - 1) % count($seriesNames)];
                    $singular = $this->singularLabel($childName);
                    $name = "{$singular} {$series} " . (100 + $productCounter);
                    $slug = Str::slug($name) . "-{$productCounter}";
                    $sku = sprintf('MB-%04d', $productCounter);

                    $price = (float) ($basePrice + ($i * 15000) + (($productCounter % 3) * 5000));
                    $hasDiscount = ($productCounter % 4 === 0);
                    $oldPrice = $hasDiscount ? round($price * 1.18, -2) : null;

                    $manufacturer = $manufacturers[$productCounter % $manufacturers->count()];
                    $collection = $collections[$productCounter % $collections->count()];
                    $sizes = $sizePresets[$kind] ?? $sizePresets['cabinet'];
                    $defaultSize = $sizes[0];

                    $product = Product::create([
                        'category_id' => $child->id,
                        'manufacturer_id' => $manufacturer->id,
                        'collection_id' => $collection->id,
                        'name' => $name,
                        'slug' => $slug,
                        'sku' => $sku,
                        'short_description' => "{$name} от {$manufacturer->name} — стильное решение в коллекции {$collection->name}.",
                        'description' => "<p>{$name} сочетает эргономику, долговечные материалы и современный дизайн. Подходит для ежедневного использования, поставляется с официальной гарантией {$manufacturer->name}.</p>",
                        'price' => $price,
                        'old_price' => $oldPrice,
                        'status' => Product::STATUS_ACTIVE,
                        'is_hit' => ($productCounter % 5 === 0),
                        'is_new' => ($productCounter % 4 === 1),
                        'is_featured' => ($productCounter % 6 === 0),
                        'width_cm' => $defaultSize[1],
                        'height_cm' => $defaultSize[2],
                        'depth_cm' => $defaultSize[3],
                        'weight_kg' => (float) (22 + ($productCounter % 45)),
                        'warranty_months' => ($productCounter % 2 === 0) ? 24 : 12,
                        'rating_avg' => round(4.2 + (($productCounter % 8) * 0.1), 2),
                        'reviews_count' => 0,
                        'views_count' => rand(35, 620),
                        'sales_count' => rand(2, 48),
                        'meta_title' => "{$name} — купить в MebelShop",
                        'meta_description' => "Заказать {$name} с доставкой и сборкой по Казахстану.",
                    ]);

                    if ($room) {
                        $product->rooms()->attach($room->id);
                    }

                    // Услуги к товару
                    $product->services()->attach([
                        $services[0]->id => ['price' => null, 'is_required' => false],
                        $services[1]->id => ['price' => null, 'is_required' => false],
                        $services[2]->id => ['price' => null, 'is_required' => false],
                    ]);

                    // Характеристики
                    AttributeValue::create([
                        'product_id' => $product->id,
                        'attribute_id' => $attributes['transform-mechanism']->id,
                        'value' => in_array($kind, ['sofa', 'bed']) ? $mechanisms[$productCounter % 3] : 'Без механизма',
                        'sort_order' => 1,
                    ]);
                    AttributeValue::create([
                        'product_id' => $product->id,
                        'attribute_id' => $attributes['frame-material']->id,
                        'value' => $frames[$productCounter % count($frames)],
                        'sort_order' => 2,
                    ]);
                    AttributeValue::create([
                        'product_id' => $product->id,
                        'attribute_id' => $attributes['filler']->id,
                        'value' => $fillers[$productCounter % count($fillers)],
                        'sort_order' => 3,
                    ]);
                    AttributeValue::create([
                        'product_id' => $product->id,
                        'attribute_id' => $attributes['country']->id,
                        'value' => $manufacturer->country,
                        'sort_order' => 4,
                    ]);
                    AttributeValue::create([
                        'product_id' => $product->id,
                        'attribute_id' => $attributes['max-load']->id,
                        'value' => (string) (120 + ($productCounter % 4) * 30),
                        'sort_order' => 5,
                    ]);
                    AttributeValue::create([
                        'product_id' => $product->id,
                        'attribute_id' => $attributes['storage-box']->id,
                        'value' => in_array($kind, ['sofa', 'bed']) && ($productCounter % 2 === 0) ? 'Да' : 'Нет',
                        'sort_order' => 6,
                    ]);

                    // 2-3 варианта (цвет + материал + размер)
                    $variantsCount = ($productCounter % 2 === 0) ? 3 : 2;
                    $outOfStockProduct = ($productCounter % 16 === 0); // 4 товара без остатка для теста подписки

                    for ($v = 0; $v < $variantsCount; $v++) {
                        $color = $colors[($productCounter + $v) % $colors->count()];
                        $material = $materials[($productCounter + $v * 2) % $materials->count()];
                        $size = $sizes[$v % count($sizes)];
                        $variantPrice = $price + ($v * 10000);
                        $variantOldPrice = $oldPrice ? ($oldPrice + ($v * 10000)) : null;

                        $variant = ProductVariant::create([
                            'product_id' => $product->id,
                            'color_id' => $color->id,
                            'material_id' => $material->id,
                            'name' => "{$color->name} / {$material->name} / {$size[0]}",
                            'sku' => sprintf('%s-V%d', $sku, $v + 1),
                            'size_label' => $size[0],
                            'price' => $variantPrice,
                            'old_price' => $variantOldPrice,
                            'width_cm' => $size[1],
                            'height_cm' => $size[2],
                            'depth_cm' => $size[3],
                            'weight_kg' => (float) (22 + ($productCounter % 45) + $v * 3),
                            'is_default' => ($v === 0),
                            'is_active' => true,
                            'sort_order' => $v + 1,
                        ]);

                        // Остатки на 2 складах + приход в stock_movements
                        foreach ($warehouses as $wIndex => $warehouse) {
                            $qty = $outOfStockProduct ? 0 : (6 + (($productCounter + $v + $wIndex) % 14));

                            Stock::create([
                                'warehouse_id' => $warehouse->id,
                                'product_id' => $product->id,
                                'product_variant_id' => $variant->id,
                                'quantity' => $qty,
                                'reserved_quantity' => 0,
                                'min_quantity' => 2,
                            ]);

                            if ($qty > 0) {
                                StockMovement::create([
                                    'warehouse_id' => $warehouse->id,
                                    'product_id' => $product->id,
                                    'product_variant_id' => $variant->id,
                                    'user_id' => $admin?->id,
                                    'type' => StockMovement::TYPE_INCOMING,
                                    'quantity' => $qty,
                                    'balance_after' => $qty,
                                    'reason' => 'Начальный ввод остатков (сидер)',
                                    'created_at' => now()->subDays(35),
                                    'updated_at' => now()->subDays(35),
                                ]);
                            }
                        }
                    }

                    // 2-3 заглушки фото товара
                    $firstVariant = $product->variants()->first();
                    for ($img = 1; $img <= 2; $img++) {
                        $variantFile = "products/{$kind}-{$img}.svg";
                        ProductImage::create([
                            'product_id' => $product->id,
                            'product_variant_id' => $img === 1 ? $firstVariant?->id : null,
                            'path' => $variantFile,
                            'thumbnail_path' => $variantFile,
                            'alt' => "{$name} — фото {$img}",
                            'is_main' => ($img === 1),
                            'sort_order' => $img,
                        ]);
                    }
                }
            }
        }
    }

    private function singularLabel(string $categoryName): string
    {
        return match ($categoryName) {
            'Прямые диваны' => 'Диван прямой',
            'Угловые диваны' => 'Диван угловой',
            'Кресла и пуфы' => 'Кресло',
            'Журнальные столики' => 'Столик журнальный',
            'ТВ-тумбы' => 'Тумба ТВ',
            'Двуспальные кровати' => 'Кровать',
            'Шкафы-купе' => 'Шкаф-купе',
            'Прикроватные тумбы' => 'Тумба прикроватная',
            'Комоды' => 'Комод',
            'Обеденные столы' => 'Стол обеденный',
            'Стулья и табуреты' => 'Стул',
            'Кухонные уголки' => 'Уголок кухонный',
            'Письменные столы' => 'Стол письменный',
            'Офисные кресла' => 'Кресло офисное',
            'Обувницы и банкетки' => 'Обувница',
            default => $categoryName,
        };
    }

    private function ensurePlaceholderImages(): void
    {
        $disk = Storage::disk('public');
        $palette = [
            'sofa' => ['Диван MebelShop', '#EFEAE2', '#8B5E3C'],
            'bed' => ['Кровать MebelShop', '#EAEFF2', '#3F5E72'],
            'wardrobe' => ['Шкаф MebelShop', '#EEECE7', '#5E503F'],
            'table' => ['Стол MebelShop', '#F2EDE4', '#9C6644'],
            'chair' => ['Стул MebelShop', '#ECF0EB', '#4A6B5D'],
            'armchair' => ['Кресло MebelShop', '#F3ECE6', '#7F5539'],
            'cabinet' => ['Корпусная мебель', '#EDEDED', '#495057'],
        ];

        foreach ($palette as $kind => [$label, $bg, $accent]) {
            for ($n = 1; $n <= 2; $n++) {
                $path = "products/{$kind}-{$n}.svg";
                $viewLabel = $n === 1 ? $label : "{$label} · ракурс {$n}";
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600">
  <rect width="800" height="600" fill="{$bg}"/>
  <rect x="80" y="100" width="640" height="360" rx="24" fill="#FFFFFF" stroke="{$accent}" stroke-width="4" stroke-opacity="0.25"/>
  <rect x="180" y="210" width="440" height="140" rx="16" fill="{$accent}" fill-opacity="0.16"/>
  <rect x="210" y="350" width="24" height="50" rx="6" fill="{$accent}" fill-opacity="0.5"/>
  <rect x="566" y="350" width="24" height="50" rx="6" fill="{$accent}" fill-opacity="0.5"/>
  <text x="400" y="520" text-anchor="middle" font-family="Arial, sans-serif" font-size="26" font-weight="600" fill="{$accent}">{$viewLabel}</text>
</svg>
SVG;
                $disk->put($path, $svg);
            }
        }
    }
}
