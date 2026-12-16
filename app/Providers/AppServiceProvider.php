<?php

namespace App\Providers;

use App\Services\Delivery\DeliveryProviderInterface;
use App\Services\Delivery\FakeDeliveryProvider;
use App\Services\Notification\LogNotificationSender;
use App\Services\Notification\NotificationSenderInterface;
use App\Services\Payment\FakePaymentGateway;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function ($app) {
            return match (config('mebelshop.payment_driver', 'fake')) {
                default => $app->make(FakePaymentGateway::class),
            };
        });

        $this->app->bind(DeliveryProviderInterface::class, function ($app) {
            return match (config('mebelshop.delivery_driver', 'fake')) {
                default => $app->make(FakeDeliveryProvider::class),
            };
        });

        $this->app->bind(NotificationSenderInterface::class, function ($app) {
            return match (config('mebelshop.notification_driver', 'log')) {
                default => $app->make(LogNotificationSender::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
        public function boot(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $pdo = DB::connection()->getPdo();
            $pdo->sqliteCreateFunction('LOWER', static function ($value): ?string {
                return $value === null ? null : mb_strtolower((string) $value, 'UTF-8');
            }, 1);
        }
    }
}
