<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Filament\Support\AdminFormats;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ShipmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'shipments';

    protected static ?string $title = 'Отправления (Фейк-доставка)';

    public function isReadOnly(): bool
    {
        return true;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tracking_number')->label('Трек-номер')->copyable()->weight('bold'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::deliveryStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::deliveryStatusColor($state)),
                Tables\Columns\TextColumn::make('cost')
                    ->label('Стоимость')
                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                Tables\Columns\TextColumn::make('shipped_at')->label('Отгружен')->dateTime('d.m.Y H:i')->placeholder('—'),
                Tables\Columns\TextColumn::make('delivered_at')->label('Доставлен')->dateTime('d.m.Y H:i')->placeholder('—'),
            ]);
    }
}
