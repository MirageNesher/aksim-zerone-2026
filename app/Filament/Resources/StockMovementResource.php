<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Filament\Support\AdminFormats;
use App\Models\StockMovement;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-up-down';

    protected static ?string $navigationGroup = 'Склад';

    protected static ?string $navigationLabel = 'Движения товаров';

    protected static ?string $modelLabel = 'движение';

    protected static ?string $pluralModelLabel = 'История движений';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_STOREKEEPER) ?? false;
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

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Операция')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::stockMovementTypeLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::stockMovementTypeColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->sortable(),
                Tables\Columns\TextColumn::make('targetWarehouse.name')
                    ->label('Склад (контрагент)')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Товар')
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('variant.sku')
                    ->label('SKU')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Кол-во')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state)
                    ->color(fn (int $state): string => $state >= 0 ? 'success' : 'danger')
                    ->weight('bold')
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance_after')
                    ->label('Остаток после')
                    ->sortable(),
                Tables\Columns\TextColumn::make('order.order_number')
                    ->label('Заказ')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Сотрудник')
                    ->placeholder('Система'),
                Tables\Columns\TextColumn::make('reason')
                    ->label('Причина')
                    ->limit(40)
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Тип операции')
                    ->options([
                        StockMovement::TYPE_INCOMING => 'Приход',
                        StockMovement::TYPE_OUTGOING => 'Отгрузка',
                        StockMovement::TYPE_RESERVE => 'Резерв',
                        StockMovement::TYPE_RELEASE => 'Снятие резерва',
                        StockMovement::TYPE_WRITE_OFF => 'Списание',
                        StockMovement::TYPE_TRANSFER => 'Перемещение',
                        StockMovement::TYPE_INVENTORY => 'Инвентаризация',
                        StockMovement::TYPE_RETURN => 'Возврат',
                    ]),
                Tables\Filters\SelectFilter::make('warehouse_id')
                    ->label('Склад')
                    ->relationship('warehouse', 'name'),
                Tables\Filters\SelectFilter::make('product_id')
                    ->label('Товар')
                    ->relationship('product', 'name')
                    ->searchable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockMovements::route('/'),
        ];
    }
}
