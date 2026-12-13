<?php

namespace App\Filament\Support;

use App\Models\Setting;
use App\Models\User;
use App\Services\Support\ActivityLogger;
use App\Services\Support\FakeIntegrationRunner;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

class DemoIntegrationActions
{
    public static function isErrorModeEnabled(): bool
    {
        return app(FakeIntegrationRunner::class)->isErrorModeEnabled();
    }

    public static function setErrorMode(bool $enabled): void
    {
        Setting::updateOrCreate(
            ['key' => 'fake_services_error_mode'],
            [
                'value' => $enabled ? 'true' : 'false',
                'group' => 'integrations',
                'type' => 'boolean',
                'label' => 'Режим имитации сбоев фейк-сервисов',
            ]
        );

        config(['mebelshop.fake_error_mode' => $enabled]);

        ActivityLogger::log(
            'integrations.error_mode_toggled',
            null,
            'Режим имитации ошибок фейк-сервисов ' . ($enabled ? 'включён' : 'выключен'),
            newValues: ['fake_services_error_mode' => $enabled]
        );

        Notification::make()
            ->title($enabled ? 'Режим имитации ошибок ВКЛЮЧЁН' : 'Режим имитации ошибок ВЫКЛЮЧЕН')
            ->body($enabled
                ? 'Фейк-сервисы оплаты, доставки и уведомлений будут возвращать ошибку 503.'
                : 'Фейк-сервисы работают в штатном режиме.')
            ->color($enabled ? 'danger' : 'success')
            ->send();
    }

    public static function resetDemoData(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        Artisan::call('migrate:fresh', [
            '--seed' => true,
            '--force' => true,
        ]);

        $admin = User::where('email', 'admin@mebelshop.test')->first();
        if ($admin) {
            Auth::login($admin);
            if (request()->hasSession()) {
                request()->session()->save();
            }
        }

        ActivityLogger::log('system.demo_reset', null, 'Выполнен сброс демо-данных (migrate:fresh --seed)');

        Notification::make()
            ->success()
            ->title('Демо-данные сброшены')
            ->body('База данных пересоздана и заполнена тестовыми данными (migrate:fresh --seed).')
            ->send();
    }
}
