<?php

namespace Database\Seeders;

use App\Models\PromoCode;
use Illuminate\Database\Seeder;

class PromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        PromoCode::create([
            'code' => 'WELCOME10',
            'description' => 'Скидка 10% на первый заказ от 50 000 ₸ (макс. 30 000 ₸)',
            'type' => PromoCode::TYPE_PERCENT,
            'value' => 10.00,
            'min_order_amount' => 50000.00,
            'max_discount_amount' => 30000.00,
            'usage_limit' => 500,
            'used_count' => 12,
            'starts_at' => now()->subDays(30),
            'expires_at' => now()->addMonths(6),
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'MEBEL15000',
            'description' => 'Скидка 15 000 ₸ при заказе от 120 000 ₸',
            'type' => PromoCode::TYPE_FIXED,
            'value' => 15000.00,
            'min_order_amount' => 120000.00,
            'max_discount_amount' => null,
            'usage_limit' => 200,
            'used_count' => 8,
            'starts_at' => now()->subDays(20),
            'expires_at' => now()->addMonths(3),
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'WINTER20',
            'description' => 'Зимняя акция: скидка 20% от 200 000 ₸ (макс. 60 000 ₸)',
            'type' => PromoCode::TYPE_PERCENT,
            'value' => 20.00,
            'min_order_amount' => 200000.00,
            'max_discount_amount' => 60000.00,
            'usage_limit' => 100,
            'used_count' => 5,
            'starts_at' => now()->subDays(15),
            'expires_at' => now()->addMonths(2),
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'EXPIRED10',
            'description' => 'Промокод с истёкшим сроком (для проверки)',
            'type' => PromoCode::TYPE_PERCENT,
            'value' => 10.00,
            'min_order_amount' => 30000.00,
            'max_discount_amount' => 20000.00,
            'usage_limit' => 50,
            'used_count' => 10,
            'starts_at' => now()->subMonths(3),
            'expires_at' => now()->subDays(5),
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'LIMITZERO',
            'description' => 'Промокод с исчерпанным лимитом (для проверки)',
            'type' => PromoCode::TYPE_FIXED,
            'value' => 10000.00,
            'min_order_amount' => 50000.00,
            'max_discount_amount' => null,
            'usage_limit' => 10,
            'used_count' => 10,
            'starts_at' => now()->subDays(30),
            'expires_at' => now()->addMonths(1),
            'is_active' => true,
        ]);
    }
}
