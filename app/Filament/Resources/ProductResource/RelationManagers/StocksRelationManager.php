<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StocksRelationManager extends RelationManager
{
    protected static string $relationship = 'stocks';

    protected static ?string $title = 'Остатки на складах';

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
                Tables\Columns\TextColumn::make('warehouse.name')->label('Склад'),
                Tables\Columns\TextColumn::make('variant.name')->label('Вариант')->placeholder('Базовый товар'),
                Tables\Columns\TextColumn::make('variant.sku')->label('SKU')->placeholder('—'),
                Tables\Columns\TextColumn::make('quantity')->label('Всего'),
                Tables\Columns\TextColumn::make('reserved_quantity')->label('В резерве'),
                Tables\Columns\TextColumn::make('available_quantity')->label('Доступно'),
                Tables\Columns\TextColumn::make('min_quantity')->label('Мин. остаток'),
            ]);
    }
}
