<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\User;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class SalesChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'График продаж за 30 дней';

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false;
    }

    protected function getData(): array
    {
        $startDate = now()->subDays(29)->startOfDay();
        $endDate = now()->endOfDay();

        $orders = Order::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_RETURNED])
            ->get(['total', 'created_at']);

        $dailyTotals = [];
        foreach ($orders as $order) {
            $key = $order->created_at->format('Y-m-d');
            $dailyTotals[$key] = ($dailyTotals[$key] ?? 0.0) + (float) $order->total;
        }

        $labels = [];
        $values = [];
        foreach (CarbonPeriod::create($startDate, '1 day', $endDate) as $date) {
            $key = $date->format('Y-m-d');
            $labels[] = $date->format('d.m');
            $values[] = round($dailyTotals[$key] ?? 0.0, 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Выручка (₸)',
                    'data' => $values,
                    'fill' => true,
                    'borderColor' => '#d97706',
                    'backgroundColor' => 'rgba(217, 119, 6, 0.14)',
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
