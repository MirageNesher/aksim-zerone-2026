<?php

namespace App\Filament\Widgets;

use App\Filament\Support\AdminFormats;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class SalesStatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false;
    }

    protected function getStats(): array
    {
        $since = now()->subDays(30);

        $activeStatuses = [
            Order::STATUS_NEW,
            Order::STATUS_AWAITING_PAYMENT,
            Order::STATUS_PAID,
            Order::STATUS_CONFIRMED,
            Order::STATUS_ASSEMBLING,
            Order::STATUS_SHIPPED,
            Order::STATUS_DELIVERED,
            Order::STATUS_COMPLETED,
        ];

        $recentOrdersQuery = Order::query()
            ->where('created_at', '>=', $since)
            ->whereIn('status', $activeStatuses);

        $revenue30d = (float) (clone $recentOrdersQuery)->sum('total');
        $ordersCount30d = (int) (clone $recentOrdersQuery)->count();
        $avgCheck30d = $ordersCount30d > 0 ? $revenue30d / $ordersCount30d : 0.0;

        $totalRevenueAllTime = (float) Order::query()
            ->whereIn('status', $activeStatuses)
            ->sum('total');

        $newOrdersCount = Order::query()
            ->where('status', Order::STATUS_NEW)
            ->count();

        $paidOrdersCount30d = (clone $recentOrdersQuery)
            ->whereNotNull('paid_at')
            ->count();

        return [
            Stat::make('Выручка (30 дней)', AdminFormats::money($revenue30d))
                ->description('Всего за всё время: ' . AdminFormats::money($totalRevenueAllTime))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Заказы (30 дней)', (string) $ordersCount30d)
                ->description("Новых сейчас: {$newOrdersCount} · Оплачено за 30 дн.: {$paidOrdersCount30d}")
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),

            Stat::make('Средний чек (30 дней)', AdminFormats::money($avgCheck30d))
                ->description('По активным и завершённым заказам')
                ->descriptionIcon('heroicon-m-calculator')
                ->color('warning'),
        ];
    }
}
