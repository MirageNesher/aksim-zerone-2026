<?php

namespace App\Filament\Support;

use App\Models\IntegrationLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Review;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Delivery\FakeDeliveryProvider;
use App\Services\Order\OrderWorkflowService;

class AdminFormats
{
    public static function money(float|int|string|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 0, '.', ' ') . ' ₸';
    }

    public static function orderStatusLabel(?string $status): string
    {
        if ($status === null || $status === '') {
            return '—';
        }

        return OrderWorkflowService::STATUS_LABELS[$status] ?? $status;
    }

    public static function orderStatusColor(?string $status): string
    {
        return match ($status) {
            Order::STATUS_NEW => 'info',
            Order::STATUS_AWAITING_PAYMENT => 'warning',
            Order::STATUS_PAID => 'success',
            Order::STATUS_CONFIRMED => 'primary',
            Order::STATUS_ASSEMBLING => 'warning',
            Order::STATUS_SHIPPED => 'info',
            Order::STATUS_DELIVERED => 'success',
            Order::STATUS_COMPLETED => 'success',
            Order::STATUS_CANCELLED => 'danger',
            Order::STATUS_RETURNED => 'gray',
            default => 'gray',
        };
    }

    public static function paymentStatusLabel(?string $status): string
    {
        return match ($status) {
            Payment::STATUS_PENDING => 'Ожидает',
            Payment::STATUS_REQUIRES_3DS => 'Ожидает 3DS',
            Payment::STATUS_PAID => 'Оплачен',
            Payment::STATUS_FAILED => 'Ошибка',
            Payment::STATUS_PARTIALLY_REFUNDED => 'Частичный возврат',
            Payment::STATUS_REFUNDED => 'Возвращён',
            default => (string) ($status ?? '—'),
        };
    }

    public static function paymentStatusColor(?string $status): string
    {
        return match ($status) {
            Payment::STATUS_PAID => 'success',
            Payment::STATUS_PENDING, Payment::STATUS_REQUIRES_3DS => 'warning',
            Payment::STATUS_PARTIALLY_REFUNDED => 'info',
            Payment::STATUS_REFUNDED => 'gray',
            Payment::STATUS_FAILED => 'danger',
            default => 'gray',
        };
    }

    public static function deliveryStatusLabel(?string $status): string
    {
        return match ($status) {
            FakeDeliveryProvider::STATUS_PENDING => 'Ожидает',
            FakeDeliveryProvider::STATUS_CREATED => 'Создано',
            FakeDeliveryProvider::STATUS_IN_TRANSIT => 'В пути',
            FakeDeliveryProvider::STATUS_OUT_FOR_DELIVERY => 'У курьера',
            FakeDeliveryProvider::STATUS_DELIVERED => 'Доставлено',
            FakeDeliveryProvider::STATUS_RETURNED => 'Возврат',
            FakeDeliveryProvider::STATUS_CANCELLED => 'Отменено',
            default => (string) ($status ?? '—'),
        };
    }

    public static function deliveryStatusColor(?string $status): string
    {
        return match ($status) {
            FakeDeliveryProvider::STATUS_DELIVERED => 'success',
            FakeDeliveryProvider::STATUS_IN_TRANSIT, FakeDeliveryProvider::STATUS_OUT_FOR_DELIVERY => 'info',
            FakeDeliveryProvider::STATUS_CREATED, FakeDeliveryProvider::STATUS_PENDING => 'warning',
            FakeDeliveryProvider::STATUS_CANCELLED => 'danger',
            FakeDeliveryProvider::STATUS_RETURNED => 'gray',
            default => 'gray',
        };
    }

    public static function productStatusLabel(?string $status): string
    {
        return match ($status) {
            Product::STATUS_DRAFT => 'Черновик',
            Product::STATUS_ACTIVE => 'Активен',
            Product::STATUS_ARCHIVED => 'В архиве',
            default => (string) ($status ?? '—'),
        };
    }

    public static function productStatusColor(?string $status): string
    {
        return match ($status) {
            Product::STATUS_ACTIVE => 'success',
            Product::STATUS_DRAFT => 'warning',
            Product::STATUS_ARCHIVED => 'gray',
            default => 'gray',
        };
    }

    public static function stockMovementTypeLabel(?string $type): string
    {
        return match ($type) {
            StockMovement::TYPE_INCOMING => 'Приход',
            StockMovement::TYPE_OUTGOING => 'Отгрузка',
            StockMovement::TYPE_RESERVE => 'Резерв',
            StockMovement::TYPE_RELEASE => 'Снятие резерва',
            StockMovement::TYPE_WRITE_OFF => 'Списание',
            StockMovement::TYPE_TRANSFER => 'Перемещение',
            StockMovement::TYPE_INVENTORY => 'Инвентаризация',
            StockMovement::TYPE_RETURN => 'Возврат',
            default => (string) ($type ?? '—'),
        };
    }

    public static function stockMovementTypeColor(?string $type): string
    {
        return match ($type) {
            StockMovement::TYPE_INCOMING, StockMovement::TYPE_RETURN => 'success',
            StockMovement::TYPE_OUTGOING, StockMovement::TYPE_WRITE_OFF => 'danger',
            StockMovement::TYPE_RESERVE, StockMovement::TYPE_TRANSFER => 'warning',
            StockMovement::TYPE_RELEASE, StockMovement::TYPE_INVENTORY => 'info',
            default => 'gray',
        };
    }

    public static function reviewStatusLabel(?string $status): string
    {
        return match ($status) {
            Review::STATUS_PENDING => 'На модерации',
            Review::STATUS_APPROVED => 'Одобрен',
            Review::STATUS_REJECTED => 'Отклонён',
            default => (string) ($status ?? '—'),
        };
    }

    public static function reviewStatusColor(?string $status): string
    {
        return match ($status) {
            Review::STATUS_APPROVED => 'success',
            Review::STATUS_PENDING => 'warning',
            Review::STATUS_REJECTED => 'danger',
            default => 'gray',
        };
    }

    public static function roleLabel(?string $role): string
    {
        return match ($role) {
            User::ROLE_ADMIN => 'Администратор',
            User::ROLE_MANAGER => 'Менеджер',
            User::ROLE_STOREKEEPER => 'Кладовщик',
            User::ROLE_CUSTOMER => 'Покупатель',
            default => (string) ($role ?? '—'),
        };
    }

    public static function roleColor(?string $role): string
    {
        return match ($role) {
            User::ROLE_ADMIN => 'danger',
            User::ROLE_MANAGER => 'primary',
            User::ROLE_STOREKEEPER => 'warning',
            User::ROLE_CUSTOMER => 'gray',
            default => 'gray',
        };
    }

    public static function notificationChannelLabel(?string $channel): string
    {
        return match ($channel) {
            Notification::CHANNEL_EMAIL => 'E-mail',
            Notification::CHANNEL_SMS => 'SMS',
            Notification::CHANNEL_DATABASE => 'Системное',
            default => (string) ($channel ?? '—'),
        };
    }

    public static function notificationStatusColor(?string $status): string
    {
        return match ($status) {
            Notification::STATUS_SENT => 'success',
            Notification::STATUS_READ => 'info',
            Notification::STATUS_PENDING => 'warning',
            Notification::STATUS_FAILED => 'danger',
            default => 'gray',
        };
    }

    public static function integrationStatusColor(?string $status): string
    {
        return match ($status) {
            IntegrationLog::STATUS_SUCCESS => 'success',
            IntegrationLog::STATUS_ERROR => 'danger',
            default => 'gray',
        };
    }
}
