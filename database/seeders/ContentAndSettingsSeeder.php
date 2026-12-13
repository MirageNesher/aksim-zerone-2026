<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ContentAndSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');

        // Заглушки баннеров
        foreach ([1 => ['#EFEAE2', '#8B5E3C', 'Новая коллекция Scandi Loft'], 2 => ['#EAEFF2', '#3F5E72', 'Скидки до 20% на диваны и кровати']] as $i => [$bg, $accent, $title]) {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1440" height="480" viewBox="0 0 1440 480">
  <rect width="1440" height="480" fill="{$bg}"/>
  <rect x="820" y="70" width="520" height="340" rx="28" fill="#FFFFFF" stroke="{$accent}" stroke-width="4" stroke-opacity="0.2"/>
  <text x="120" y="210" font-family="Arial, sans-serif" font-size="44" font-weight="700" fill="{$accent}">{$title}</text>
  <text x="120" y="265" font-family="Arial, sans-serif" font-size="24" fill="#495057">MebelShop — мебель для вашего дома</text>
</svg>
SVG;
            $disk->put("banners/hero-{$i}.svg", $svg);
        }

        Banner::create([
            'title' => 'Новая коллекция Scandi Loft',
            'subtitle' => 'Натуральный массив дуба и износостойкий велюр со склада в Алматы',
            'image_desktop' => 'banners/hero-1.svg',
            'image_mobile' => 'banners/hero-1.svg',
            'link_url' => '/catalog',
            'button_text' => 'Перейти в каталог',
            'position' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Banner::create([
            'title' => 'Скидки до 20% на диваны и кровати',
            'subtitle' => 'Промокод WELCOME10 даёт дополнительную скидку 10% на первый заказ',
            'image_desktop' => 'banners/hero-2.svg',
            'image_mobile' => 'banners/hero-2.svg',
            'link_url' => '/catalog?discount=1',
            'button_text' => 'Смотреть акции',
            'position' => 'hero',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        // Обязательные статические страницы из README.md
        $pages = [
            [
                'title' => 'О компании',
                'slug' => 'about',
                'content' => '<h2>MebelShop — интернет-магазин современной мебели</h2><p>Мы создаём и доставляем мебель для гостиной, спальни, кухни и кабинета по всему Казахстану. Собственные склады в Алматы и Астане позволяют отгружать популярные модели в течение 1–2 дней.</p>',
                'sort_order' => 1,
            ],
            [
                'title' => 'Контакты',
                'slug' => 'contacts',
                'content' => '<h2>Контакты MebelShop</h2><p><strong>Шоурум и склад Алматы:</strong> пр. Райымбека, 212А<br><strong>Склад Астана:</strong> ш. Алаш, 34/2<br><strong>Телефон:</strong> +7 727 310 20 10<br><strong>Email:</strong> info@mebelshop.test<br><strong>Режим работы:</strong> ежедневно с 09:00 до 20:00</p>',
                'sort_order' => 2,
            ],
            [
                'title' => 'Доставка и оплата',
                'slug' => 'delivery-and-payment',
                'content' => '<h2>Доставка и оплата</h2><p>Доставка по Алматы и Астане осуществляется собственной службой логистики, в регионы — транспортной компанией. Доступна онлайн-оплата картой (FakePay), а также оплата при получении.</p>',
                'sort_order' => 3,
            ],
            [
                'title' => 'Гарантия и возврат',
                'slug' => 'warranty-and-returns',
                'content' => '<h2>Гарантия и возврат</h2><p>На всю мебель действует гарантия от 12 до 24 месяцев. Вы можете оформить возврат товара надлежащего качества в течение 14 дней при сохранении товарного вида и упаковки.</p>',
                'sort_order' => 4,
            ],
        ];

        foreach ($pages as $page) {
            Page::create(array_merge($page, ['is_active' => true]));
        }

        // Отзывы на товары (одобренные и на модерации)
        $products = Product::take(15)->get();
        $customers = User::where('role', User::ROLE_CUSTOMER)->take(10)->get();
        $manager = User::where('role', User::ROLE_MANAGER)->first();

        foreach ($products as $idx => $product) {
            $customer = $customers[$idx % $customers->count()];
            $isPending = ($idx >= 12);

            Review::create([
                'product_id' => $product->id,
                'user_id' => $customer->id,
                'author_name' => $customer->name,
                'rating' => ($idx % 3 === 0) ? 4 : 5,
                'pros' => 'Качественная фурнитура, приятная ткань, аккуратная сборка.',
                'cons' => $idx % 4 === 0 ? 'Ждали доставку на один день дольше плана.' : null,
                'comment' => "Заказывали «{$product->name}» в Алматы. В интерьере смотрится отлично, полностью соответствует описанию.",
                'is_verified_purchase' => ($idx % 2 === 0),
                'status' => $isPending ? Review::STATUS_PENDING : Review::STATUS_APPROVED,
                'moderated_by' => $isPending ? null : $manager?->id,
                'moderated_at' => $isPending ? null : now()->subDays(2),
            ]);

            if (! $isPending) {
                $product->update(['reviews_count' => 1]);
            }
        }

        // Посты блога «Идеи для интерьера»
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        Post::create([
            'title' => 'Как выбрать диван в небольшую гостиную',
            'slug' => 'kak-vybrat-divan-v-nebolshuyu-gostinuyu',
            'excerpt' => 'Разбираем габариты, механизмы трансформации и практичные ткани для компактных квартир.',
            'content' => '<p>При выборе дивана для небольшой комнаты ориентируйтесь на глубину посадки до 95 см и светлые оттенки обивки...</p>',
            'author_id' => $admin?->id,
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subDays(10),
        ]);

        Post::create([
            'title' => 'Сочетание массива дуба и мягкого велюра в спальне',
            'slug' => 'sochetanie-massiva-duba-i-velyura-v-spalne',
            'excerpt' => 'Тёплые фактуры и нейтральная палитра — главные тренды интерьера 2026 года.',
            'content' => '<p>Натуральное дерево в паре с матовым велюром создаёт спокойную атмосферу для отдыха...</p>',
            'author_id' => $admin?->id,
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subDays(4),
        ]);

        // Настройки магазина
        $settings = [
            ['store_name', 'MebelShop', 'general', 'string', 'Название магазина'],
            ['store_phone', '+7 727 310 20 10', 'general', 'string', 'Контактный телефон'],
            ['store_email', 'info@mebelshop.test', 'general', 'string', 'Email магазина'],
            ['company_legal_name', 'ТОО «MebelShop Kazakhstan»', 'general', 'string', 'Юридическое название'],
            ['company_bin', '240140012345', 'general', 'string', 'БИН/ИИН'],
            ['company_address', 'г. Алматы, пр. Райымбека, 212А', 'general', 'string', 'Юридический адрес'],
            ['currency_symbol', '₸', 'general', 'string', 'Символ валюты'],
            ['free_delivery_threshold', '150000', 'delivery', 'decimal', 'Порог бесплатной доставки (₸)'],
            ['order_payment_timeout_min', '30', 'orders', 'integer', 'Таймаут неоплаченного заказа (мин)'],
            ['auto_complete_days', '7', 'orders', 'integer', 'Автозавершение заказа после доставки (дней)'],
            ['fake_services_error_mode', 'false', 'integrations', 'boolean', 'Режим имитации сбоев фейк-сервисов'],
        ];

        foreach ($settings as [$key, $value, $group, $type, $label]) {
            Setting::create([
                'key' => $key,
                'value' => $value,
                'group' => $group,
                'type' => $type,
                'label' => $label,
            ]);
        }
    }
}
