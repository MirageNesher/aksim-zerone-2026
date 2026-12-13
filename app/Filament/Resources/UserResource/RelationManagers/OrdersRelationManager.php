<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Filament\Support\AdminFormats;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Заказы клиента';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->label('Номер')->weight('bold'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::orderStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::orderStatusColor($state)),
                Tables\Columns\TextColumn::make('total')
                    ->label('Сумма')
                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                Tables\Columns\TextColumn::make('created_at')->label('Дата')->dateTime('d.m.Y H:i'),
            ]);
    }
}
