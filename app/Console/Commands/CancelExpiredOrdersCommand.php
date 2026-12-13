<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Order\OrderWorkflowService;
use Illuminate\Console\Command;

class CancelExpiredOrdersCommand extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Отменяет неоплаченные онлайн-заказы старше ORDER_PAYMENT_TIMEOUT_MIN и снимает резерв';

    public function handle(OrderWorkflowService $workflow): int
    {
        $timeoutMin = max(1, (int) config('mebelshop.order_payment_timeout_min', 30));
        $cutoff = now()->subMinutes($timeoutMin);

        $expiredOrders = Order::query()
            ->where('status', Order::STATUS_AWAITING_PAYMENT)
            ->where(function ($query) use ($cutoff) {
                $query->where('payment_expires_at', '<=', now())
                    ->orWhere(function ($q) use ($cutoff) {
                        $q->whereNull('payment_expires_at')
                            ->where('created_at', '<=', $cutoff);
                    });
            })
            ->get();

        $cancelled = 0;

        foreach ($expiredOrders as $order) {
            $workflow->transition(
                $order,
                Order::STATUS_CANCELLED,
                null,
                "Автоматическая отмена: истекло время ожидания оплаты ({$timeoutMin} мин.)"
            );
            $cancelled++;
        }

        $this->info("Отменено просроченных заказов: {$cancelled}");

        return self::SUCCESS;
    }
}
