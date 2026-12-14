<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $citiesData = [
            [
                'name' => 'Алматы',
                'slug' => 'almaty',
                'region' => 'г. Алматы',
                'delivery_base_price' => 5000.00,
                'free_delivery_threshold' => 150000.00,
                'delivery_days_min' => 1,
                'delivery_days_max' => 2,
                'sort_order' => 1,
                'districts' => [
                    ['name' => 'Алмалинский', 'delivery_price' => 4500.00],
                    ['name' => 'Ауэзовский', 'delivery_price' => 5000.00],
                    ['name' => 'Бостандыкский', 'delivery_price' => 4500.00],
                    ['name' => 'Жетысуский', 'delivery_price' => 5500.00],
                    ['name' => 'Медеуский', 'delivery_price' => 5500.00],
                    ['name' => 'Наурызбайский', 'delivery_price' => 6500.00],
                    ['name' => 'Турксибский', 'delivery_price' => 6000.00],
                    ['name' => 'Алатауский', 'delivery_price' => 6500.00],
                ],
            ],
            [
                'name' => 'Астана',
                'slug' => 'astana',
                'region' => 'г. Астана',
                'delivery_base_price' => 6000.00,
                'free_delivery_threshold' => 180000.00,
                'delivery_days_min' => 1,
                'delivery_days_max' => 3,
                'sort_order' => 2,
                'districts' => [
                    ['name' => 'Алматы', 'delivery_price' => 5500.00],
                    ['name' => 'Байконыр', 'delivery_price' => 6000.00],
                    ['name' => 'Есиль', 'delivery_price' => 5500.00],
                    ['name' => 'Нура', 'delivery_price' => 6000.00],
                    ['name' => 'Сарыарка', 'delivery_price' => 6000.00],
                    ['name' => 'Сарайшык', 'delivery_price' => 6500.00],
                ],
            ],
            [
                'name' => 'Шымкент',
                'slug' => 'shymkent',
                'region' => 'г. Шымкент',
                'delivery_base_price' => 8500.00,
                'free_delivery_threshold' => 250000.00,
                'delivery_days_min' => 3,
                'delivery_days_max' => 5,
                'sort_order' => 3,
                'districts' => [
                    ['name' => 'Абайский', 'delivery_price' => 8500.00],
                    ['name' => 'Аль-Фарабийский', 'delivery_price' => 8000.00],
                    ['name' => 'Енбекшинский', 'delivery_price' => 8500.00],
                    ['name' => 'Каратауский', 'delivery_price' => 9000.00],
                    ['name' => 'Туранский', 'delivery_price' => 9000.00],
                ],
            ],
            [
                'name' => 'Караганда',
                'slug' => 'karaganda',
                'region' => 'Карагандинская область',
                'delivery_base_price' => 9000.00,
                'free_delivery_threshold' => 250000.00,
                'delivery_days_min' => 3,
                'delivery_days_max' => 6,
                'sort_order' => 4,
                'districts' => [
                    ['name' => 'Казыбекбийский', 'delivery_price' => 9000.00],
                    ['name' => 'Алихана Бокейхана', 'delivery_price' => 9500.00],
                ],
            ],
            [
                'name' => 'Актобе',
                'slug' => 'aktobe',
                'region' => 'Актюбинская область',
                'delivery_base_price' => 11000.00,
                'free_delivery_threshold' => 300000.00,
                'delivery_days_min' => 4,
                'delivery_days_max' => 7,
                'sort_order' => 5,
                'districts' => [
                    ['name' => 'Алматы', 'delivery_price' => 11000.00],
                    ['name' => 'Астана', 'delivery_price' => 11000.00],
                ],
            ],
        ];

        $almaty = null;
        $astana = null;

        foreach ($citiesData as $cityData) {
            $districts = $cityData['districts'];
            unset($cityData['districts']);

            $city = City::create($cityData);

            if ($city->slug === 'almaty') {
                $almaty = $city;
            } elseif ($city->slug === 'astana') {
                $astana = $city;
            }

            foreach ($districts as $index => $districtData) {
                District::create([
                    'city_id' => $city->id,
                    'name' => $districtData['name'],
                    'delivery_price' => $districtData['delivery_price'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]);
            }
        }

        Warehouse::create([
            'name' => 'Основной склад Алматы',
            'code' => 'WH-ALA-01',
            'city_id' => $almaty?->id,
            'address' => 'г. Алматы, пр. Райымбека, 212А',
            'phone' => '+7 727 310 20 10',
            'is_active' => true,
            'is_default' => true,
        ]);

        Warehouse::create([
            'name' => 'Региональный склад Астана',
            'code' => 'WH-AST-01',
            'city_id' => $astana?->id,
            'address' => 'г. Астана, ш. Алаш, 34/2',
            'phone' => '+7 7172 64 15 20',
            'is_active' => true,
            'is_default' => false,
        ]);
    }
}
