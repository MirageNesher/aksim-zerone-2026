<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IntegrationLogResource\Pages;
use App\Filament\Support\AdminFormats;
use App\Models\IntegrationLog;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class IntegrationLogResource extends Resource
{
    protected static ?string $model = IntegrationLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-server-stack';

    protected static ?string $navigationGroup = 'Интеграции (демо)';

    protected static ?string $navigationLabel = 'Журнал интеграций';

    protected static ?string $modelLabel = 'запись лога';

    protected static ?string $pluralModelLabel = 'Журнал интеграций';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Запрос к фейк-сервису')
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('service')->label('Сервис')->badge(),
                    Infolists\Components\TextEntry::make('action')->label('Метод / действие'),
                    Infolists\Components\TextEntry::make('status')
                        ->label('Статус')
                        ->badge()
                        ->color(fn (?string $state): string => AdminFormats::integrationStatusColor($state)),
                    Infolists\Components\TextEntry::make('http_code')->label('HTTP-код')->placeholder('—'),
                    Infolists\Components\TextEntry::make('duration_ms')->label('Длительность (мс)')->placeholder('—'),
                    Infolists\Components\TextEntry::make('order.order_number')->label('Заказ')->placeholder('—'),
                    Infolists\Components\TextEntry::make('error_message')->label('Ошибка')->placeholder('—')->columnSpanFull(),
                    Infolists\Components\TextEntry::make('request_payload')
                        ->label('Request Payload')
                        ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '—')
                        ->columnSpanFull(),
                    Infolists\Components\TextEntry::make('response_payload')
                        ->label('Response Payload')
                        ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '—')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Время')->dateTime('d.m.Y H:i:s')->sortable(),
                Tables\Columns\TextColumn::make('service')->label('Сервис')->badge()->sortable(),
                Tables\Columns\TextColumn::make('action')->label('Метод')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('order.order_number')->label('Заказ')->placeholder('—')->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (?string $state): string => AdminFormats::integrationStatusColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('http_code')->label('HTTP')->sortable(),
                Tables\Columns\TextColumn::make('duration_ms')->label('Время (мс)')->sortable(),
                Tables\Columns\TextColumn::make('error_message')->label('Ошибка')->limit(40)->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service')
                    ->label('Сервис')
                    ->options([
                        'payment' => 'FakePay (Оплата)',
                        'delivery' => 'Фейк-доставка',
                        'notification' => 'Уведомления',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        IntegrationLog::STATUS_SUCCESS => 'Успех',
                        IntegrationLog::STATUS_ERROR => 'Ошибка',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageIntegrationLogs::route('/'),
        ];
    }
}
