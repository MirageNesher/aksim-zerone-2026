<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $passwordHash = Hash::make('password');

        // 4 обязательных аккаунта из README.md
        User::create([
            'name' => 'Администратор MebelShop',
            'email' => 'admin@mebelshop.test',
            'phone' => '+7 701 100 00 01',
            'email_verified_at' => now(),
            'password' => $passwordHash,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ]);

        User::create([
            'name' => 'Айгуль Нурланова (Менеджер)',
            'email' => 'manager@mebelshop.test',
            'phone' => '+7 701 100 00 02',
            'email_verified_at' => now(),
            'password' => $passwordHash,
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ]);

        User::create([
            'name' => 'Ерлан Сериков (Кладовщик)',
            'email' => 'stock@mebelshop.test',
            'phone' => '+7 701 100 00 03',
            'email_verified_at' => now(),
            'password' => $passwordHash,
            'role' => User::ROLE_STOREKEEPER,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ]);

        $mainClient = User::create([
            'name' => 'Данияр Касымов',
            'email' => 'client@mebelshop.test',
            'phone' => '+7 707 200 00 01',
            'email_verified_at' => now(),
            'password' => $passwordHash,
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'bonus_points' => 4500,
            'remember_token' => Str::random(10),
        ]);

        $cities = City::with('districts')->get();
        $almaty = $cities->firstWhere('slug', 'almaty') ?? $cities->first();

        if ($almaty) {
            Address::create([
                'user_id' => $mainClient->id,
                'city_id' => $almaty->id,
                'district_id' => $almaty->districts->first()?->id,
                'label' => 'Дом',
                'recipient_name' => $mainClient->name,
                'recipient_phone' => $mainClient->phone,
                'street' => 'ул. Толе би',
                'building' => '155',
                'apartment' => '42',
                'entrance' => '2',
                'floor' => '5',
                'has_elevator' => true,
                'is_default' => true,
            ]);
        }

        // 20 дополнительных клиентов (итого 21 покупатель)
        $customers = [
            ['Алия Смагулова', 'aliya.smagulova@mebelshop.test', '+7 701 311 10 01'],
            ['Тимур Бекетов', 'timur.beketov@mebelshop.test', '+7 702 311 10 02'],
            ['Мадина Омарова', 'madina.omarova@mebelshop.test', '+7 705 311 10 03'],
            ['Арман Жумабеков', 'arman.zhumabekov@mebelshop.test', '+7 707 311 10 04'],
            ['Динара Искакова', 'dinara.iskakova@mebelshop.test', '+7 777 311 10 05'],
            ['Руслан Ахметов', 'ruslan.akhmetov@mebelshop.test', '+7 701 311 10 06'],
            ['Камила Садыкова', 'kamila.sadykova@mebelshop.test', '+7 702 311 10 07'],
            ['Олжас Тулегенов', 'olzhas.tulegenov@mebelshop.test', '+7 705 311 10 08'],
            ['Жанар Муканова', 'zhanar.mukanova@mebelshop.test', '+7 707 311 10 09'],
            ['Максим Ким', 'maxim.kim@mebelshop.test', '+7 777 311 10 10'],
            ['Елена Соколова', 'elena.sokolova@mebelshop.test', '+7 701 311 10 11'],
            ['Нурсултан Болатов', 'nursultan.bolatov@mebelshop.test', '+7 702 311 10 12'],
            ['Сауле Кенжебаева', 'saule.kenzhebaeva@mebelshop.test', '+7 705 311 10 13'],
            ['Дмитрий Морозов', 'dmitry.morozov@mebelshop.test', '+7 707 311 10 14'],
            ['Асем Рахимова', 'asem.rakhimova@mebelshop.test', '+7 777 311 10 15'],
            ['Бауыржан Досов', 'bauyrzhan.dosov@mebelshop.test', '+7 701 311 10 16'],
            ['Гульнар Алиева', 'gulnar.alieva@mebelshop.test', '+7 702 311 10 17'],
            ['Илья Волков', 'ilya.volkov@mebelshop.test', '+7 705 311 10 18'],
            ['Айнур Сейтова', 'ainur.seitova@mebelshop.test', '+7 707 311 10 19'],
            ['Санжар Нуртаев', 'sanzhar.nurtaev@mebelshop.test', '+7 777 311 10 20'],
        ];

        $streets = [
            'пр. Абая', 'ул. Сатпаева', 'пр. Достык', 'ул. Гоголя',
            'ул. Назарбаева', 'пр. Туран', 'ул. Кабанбай батыра', 'ул. Сейфуллина',
        ];

        foreach ($customers as $idx => [$name, $email, $phone]) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'email_verified_at' => now()->subDays(rand(1, 60)),
                'password' => $passwordHash,
                'role' => User::ROLE_CUSTOMER,
                'is_active' => true,
                'bonus_points' => ($idx % 4 === 0) ? rand(500, 12000) : 0,
                'remember_token' => Str::random(10),
            ]);

            if ($cities->isNotEmpty()) {
                $city = $cities[$idx % $cities->count()];
                $district = $city->districts->isNotEmpty()
                    ? $city->districts[$idx % $city->districts->count()]
                    : null;

                Address::create([
                    'user_id' => $user->id,
                    'city_id' => $city->id,
                    'district_id' => $district?->id,
                    'label' => $idx % 3 === 0 ? 'Офис' : 'Дом',
                    'recipient_name' => $name,
                    'recipient_phone' => $phone,
                    'street' => $streets[$idx % count($streets)],
                    'building' => (string) (12 + $idx * 3),
                    'apartment' => (string) (5 + ($idx * 7) % 90),
                    'entrance' => (string) (1 + ($idx % 4)),
                    'floor' => (string) (1 + ($idx % 9)),
                    'has_elevator' => ($idx % 2 === 0),
                    'is_default' => true,
                ]);
            }
        }
    }
}
