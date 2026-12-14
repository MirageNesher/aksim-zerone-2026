<?php

namespace App\Filament\Pages;

use App\Filament\Support\DemoIntegrationActions;
use Filament\Actions;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class DemoIntegrations extends Page
{

    protected static ?string $slug = 'demo-integrations';

    protected static ?string $navigationIcon = 'heroicon-o-wrench';

    protected static ?string $navigationGroup = 'Интеграции (демо)';

    protected static ?string $navigationLabel = 'Управление демо-режимом';

    protected static ?string $title = 'Интеграции (демо) — управление и сброс';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.demo-integrations';

    public bool $fake_services_error_mode = false;

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->fake_services_error_mode = DemoIntegrationActions::isErrorModeEnabled();
        $this->form->fill([
            'fake_services_error_mode' => $this->fake_services_error_mode,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Toggle::make('fake_services_error_mode')
                ->label('Режим имитации ошибок фейк-сервисов (fake_services_error_mode)')
                ->helperText('При включении FakePay, Фейк-доставка и Уведомления возвращают HTTP 503 без падения оформления заказа.')
                ->live()
                ->afterStateUpdated(function (bool $state): void {
                    $this->fake_services_error_mode = $state;
                    DemoIntegrationActions::setErrorMode($state);
                }),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('reset_demo_data')
                ->label('Сбросить демо-данные (migrate:fresh --seed)')
                ->icon('heroicon-o-arrow-path')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Сбросить демо-данные?')
                ->modalDescription('Выполнит php artisan migrate:fresh --seed и восстановит исходный набор тестовых данных.')
                ->action(fn () => DemoIntegrationActions::resetDemoData()),
        ];
    }
}
