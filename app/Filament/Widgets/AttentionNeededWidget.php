<?php

namespace App\Filament\Widgets;

use App\Models\IntegrationLog;
use App\Models\Order;
use App\Models\Review;
use App\Models\Stock;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class AttentionNeededWidget extends Widget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.attention-needed-widget';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getItems(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        $items = [];

        $newOrdersCount = Order::where('status', Order::STATUS_NEW)->count();
        $paidOrdersCount = Order::where('status', Order::STATUS_PAID)->count();
        $assemblingOrdersCount = Order::whereIn('status', [
            Order::STATUS_CONFIRMED,
            Order::STATUS_ASSEMBLING,
        ])->count();
        $lowStockCount = Stock::query()
            ->whereRaw('quantity <= reserved_quantity + min_quantity')
            ->count();

        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER)) {
            $items[] = [
                'label' => 'Новые заказы',
                'count' => $newOrdersCount,
                'description' => 'Требуют обработки и подтверждения',
                'url' => url('/admin/orders'),
                'color' => $newOrdersCount > 0 ? 'warning' : 'success',
                'icon' => 'heroicon-o-bell-alert',
            ];

            $items[] = [
                'label' => 'Оплачены, ждут подтверждения',
                'count' => $paidOrdersCount,
                'description' => 'Оплата прошла, можно подтверждать',
                'url' => url('/admin/orders'),
                'color' => $paidOrdersCount > 0 ? 'info' : 'gray',
                'icon' => 'heroicon-o-credit-card',
            ];
        }

        $items[] = [
            'label' => 'Заказы на сборку и отгрузку',
            'count' => $assemblingOrdersCount,
            'description' => 'Подтверждённые и комплектуемые заказы',
            'url' => url('/admin/orders'),
            'color' => $assemblingOrdersCount > 0 ? 'warning' : 'success',
            'icon' => 'heroicon-o-truck',
        ];

        $items[] = [
            'label' => 'Товары с низким остатком',
            'count' => $lowStockCount,
            'description' => 'Свободный остаток не превышает минимум',
            'url' => url('/admin/stocks'),
            'color' => $lowStockCount > 0 ? 'danger' : 'success',
            'icon' => 'heroicon-o-exclamation-triangle',
        ];

        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER)) {
            $pendingReviewsCount = Review::where('status', Review::STATUS_PENDING)->count();
            $items[] = [
                'label' => 'Отзывы на модерации',
                'count' => $pendingReviewsCount,
                'description' => 'Ожидают проверки и публикации',
                'url' => url('/admin/reviews'),
                'color' => $pendingReviewsCount > 0 ? 'warning' : 'success',
                'icon' => 'heroicon-o-chat-bubble-left-ellipsis',
            ];
        }

        if ($user->isAdmin()) {
            $integrationErrorsCount = IntegrationLog::query()
                ->where('status', IntegrationLog::STATUS_ERROR)
                ->where('created_at', '>=', now()->subDay())
                ->count();

            $items[] = [
                'label' => 'Ошибки интеграций (24 ч.)',
                'count' => $integrationErrorsCount,
                'description' => 'Сбои FakePay, доставки и уведомлений',
                'url' => url('/admin/integration-logs'),
                'color' => $integrationErrorsCount > 0 ? 'danger' : 'success',
                'icon' => 'heroicon-o-cpu-chip',
            ];
        }

        return $items;
    }
}
