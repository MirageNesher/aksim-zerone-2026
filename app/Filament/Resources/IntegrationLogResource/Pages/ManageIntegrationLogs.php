<?php

namespace App\Filament\Resources\IntegrationLogResource\Pages;

use App\Filament\Resources\IntegrationLogResource;
use App\Filament\Support\DemoIntegrationActions;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageIntegrationLogs extends ManageRecords
{
    protected static string $resource = IntegrationLogResource::class;

    protected function getHeaderActions(): array
    {
        $errorMode = DemoIntegrationActions::isErrorModeEnabled();

        return [
            Actions\Action::make('toggle_error_mode')
                ->label($errorMode ? 'Выключить режим сбоев (Error Mode: ON)' : 'Включить режим сбоев (Error Mode: OFF)')
                ->icon($errorMode ? 'heroicon-o-shield-exclamation' : 'heroicon-o-shield-check')
                ->color($errorMode ? 'danger' : 'warning')
                ->requiresConfirmation()
                ->action(fn () => DemoIntegrationActions::setErrorMode(! DemoIntegrationActions::isErrorModeEnabled())),

            Actions\Action::make('reset_demo_data')
                ->label('Сбросить демо-данные (migrate:fresh --seed)')
                ->icon('heroicon-o-arrow-path')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Сбросить всю базу и заполнить демо-данными?')
                ->modalDescription('Будут удалены все текущие изменения и повторно выполнены миграции и сидеры.')
                ->action(fn () => DemoIntegrationActions::resetDemoData()),
        ];
    }
}
