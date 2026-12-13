<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockResource\Pages;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use App\Services\Support\ActivityLogger;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class StockResource extends Resource
{
    protected static ?string $model = Stock::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'Склад';

    protected static ?string $navigationLabel = 'Остатки';

    protected static ?string $modelLabel = 'остаток';

    protected static ?string $pluralModelLabel = 'Остатки на складах';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = Stock::query()
            ->whereRaw('quantity <= reserved_quantity + min_quantity')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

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

    public static function canManageStock(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_STOREKEEPER) ?? false;
    }

    public static function table(Table $table): Table
    {
        $canManage = fn (): bool => static::canManageStock();

        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Товар')
                    ->searchable()
                    ->sortable()
                    ->limit(35),
                Tables\Columns\TextColumn::make('variant.name')
                    ->label('Вариант')
                    ->placeholder('Базовый товар')
                    ->searchable(),
                Tables\Columns\TextColumn::make('variant.sku')
                    ->label('SKU')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Остаток')
                    ->sortable(),
                Tables\Columns\TextColumn::make('reserved_quantity')
                    ->label('Резерв')
                    ->sortable(),
                Tables\Columns\TextColumn::make('available_quantity')
                    ->label('Доступно')
                    ->badge()
                    ->color(fn (Stock $record): string => match (true) {
                        $record->available_quantity <= 0 => 'danger',
                        $record->available_quantity <= $record->min_quantity => 'warning',
                        default => 'success',
                    }),
                Tables\Columns\TextColumn::make('min_quantity')
                    ->label('Мин.')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('warehouse_id')
                    ->label('Склад')
                    ->relationship('warehouse', 'name'),
                Tables\Filters\SelectFilter::make('product_id')
                    ->label('Товар')
                    ->relationship('product', 'name')
                    ->searchable(),
                Tables\Filters\Filter::make('low_stock')
                    ->label('Низкий остаток')
                    ->query(fn (Builder $query): Builder => $query->whereRaw('quantity <= reserved_quantity + min_quantity')),
                Tables\Filters\Filter::make('out_of_stock')
                    ->label('Нет в наличии')
                    ->query(fn (Builder $query): Builder => $query->whereRaw('quantity <= reserved_quantity')),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('incoming')
                        ->label('Приход')
                        ->icon('heroicon-o-plus-circle')
                        ->color('success')
                        ->visible($canManage)
                        ->form([
                            Forms\Components\TextInput::make('quantity')
                                ->label('Количество прихода')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->required(),
                            Forms\Components\TextInput::make('reason')
                                ->label('Основание / комментарий')
                                ->default('Поступление на склад'),
                        ])
                        ->action(function (Stock $record, array $data): void {
                            static::runStockOperation(function () use ($record, $data): void {
                                $movement = app(StockService::class)->incoming(
                                    warehouseId: $record->warehouse_id,
                                    productId: $record->product_id,
                                    variantId: $record->product_variant_id,
                                    quantity: (int) $data['quantity'],
                                    userId: Auth::id(),
                                    reason: $data['reason'] ?? null,
                                );
                                ActivityLogger::log('stock.incoming', $movement, "Приход +{$data['quantity']} шт. ({$record->product?->name})");
                            }, 'Приход зафиксирован');
                        }),

                    Tables\Actions\Action::make('write_off')
                        ->label('Списание')
                        ->icon('heroicon-o-minus-circle')
                        ->color('danger')
                        ->visible($canManage)
                        ->form([
                            Forms\Components\TextInput::make('quantity')
                                ->label('Количество для списания')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->required(),
                            Forms\Components\TextInput::make('reason')
                                ->label('Причина списания')
                                ->required()
                                ->default('Списание со склада'),
                        ])
                        ->action(function (Stock $record, array $data): void {
                            static::runStockOperation(function () use ($record, $data): void {
                                $movement = app(StockService::class)->writeOff(
                                    warehouseId: $record->warehouse_id,
                                    productId: $record->product_id,
                                    variantId: $record->product_variant_id,
                                    quantity: (int) $data['quantity'],
                                    userId: Auth::id(),
                                    reason: $data['reason'] ?? null,
                                );
                                ActivityLogger::log('stock.write_off', $movement, "Списание -{$data['quantity']} шт. ({$record->product?->name})");
                            }, 'Списание выполнено');
                        }),

                    Tables\Actions\Action::make('transfer')
                        ->label('Перемещение')
                        ->icon('heroicon-o-arrows-right-left')
                        ->color('warning')
                        ->visible($canManage)
                        ->form(fn (Stock $record): array => [
                            Forms\Components\Select::make('target_warehouse_id')
                                ->label('Склад-получатель')
                                ->options(fn () => Warehouse::where('is_active', true)
                                    ->whereKeyNot($record->warehouse_id)
                                    ->pluck('name', 'id'))
                                ->required(),
                            Forms\Components\TextInput::make('quantity')
                                ->label('Количество для перемещения')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->required(),
                            Forms\Components\TextInput::make('reason')
                                ->label('Комментарий')
                                ->default('Перемещение между складами'),
                        ])
                        ->action(function (Stock $record, array $data): void {
                            static::runStockOperation(function () use ($record, $data): void {
                                $res = app(StockService::class)->transfer(
                                    fromWarehouseId: $record->warehouse_id,
                                    toWarehouseId: (int) $data['target_warehouse_id'],
                                    productId: $record->product_id,
                                    variantId: $record->product_variant_id,
                                    quantity: (int) $data['quantity'],
                                    userId: Auth::id(),
                                    reason: $data['reason'] ?? null,
                                );
                                ActivityLogger::log('stock.transfer', $res['outgoing'], "Перемещение {$data['quantity']} шт. ({$record->product?->name})");
                            }, 'Перемещение выполнено');
                        }),

                    Tables\Actions\Action::make('adjust_inventory')
                        ->label('Инвентаризация')
                        ->icon('heroicon-o-clipboard-document-check')
                        ->color('info')
                        ->visible($canManage)
                        ->form(fn (Stock $record): array => [
                            Forms\Components\TextInput::make('actual_quantity')
                                ->label('Фактический остаток на складе')
                                ->numeric()
                                ->integer()
                                ->minValue($record->reserved_quantity)
                                ->default($record->quantity)
                                ->helperText("Зарезервировано: {$record->reserved_quantity} шт.")
                                ->required(),
                            Forms\Components\TextInput::make('reason')
                                ->label('Основание / акт инвентаризации')
                                ->default('Инвентаризация склада'),
                        ])
                        ->action(function (Stock $record, array $data): void {
                            static::runStockOperation(function () use ($record, $data): void {
                                $movement = app(StockService::class)->adjustInventory(
                                    warehouseId: $record->warehouse_id,
                                    productId: $record->product_id,
                                    variantId: $record->product_variant_id,
                                    actualQuantity: (int) $data['actual_quantity'],
                                    userId: Auth::id(),
                                    reason: $data['reason'] ?? null,
                                );
                                ActivityLogger::log('stock.inventory', $movement, "Инвентаризация: факт {$data['actual_quantity']} шт. ({$record->product?->name})");
                            }, 'Инвентаризация проведена');
                        }),
                ])->label('Операции'),
            ]);
    }

    /**
     * Форма выбора склада, товара и варианта для шапки таблицы.
     *
     * @return array<int, Forms\Components\Component>
     */
    public static function skuSelectorSchema(): array
    {
        return [
            Forms\Components\Select::make('warehouse_id')
                ->label('Склад')
                ->options(fn () => Warehouse::where('is_active', true)->pluck('name', 'id'))
                ->required(),
            Forms\Components\Select::make('product_id')
                ->label('Товар')
                ->options(fn () => Product::orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('product_variant_id', null))
                ->required(),
            Forms\Components\Select::make('product_variant_id')
                ->label('Вариант (SKU)')
                ->options(fn (Get $get) => $get('product_id')
                    ? ProductVariant::where('product_id', $get('product_id'))
                        ->get()
                        ->mapWithKeys(fn (ProductVariant $v) => [$v->id => "{$v->name} ({$v->sku})"])
                    : [])
                ->searchable()
                ->nullable(),
        ];
    }

    public static function runStockOperation(callable $operation, string $successTitle): void
    {
        try {
            $operation();
            Notification::make()
                ->success()
                ->title($successTitle)
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->danger()
                ->title('Ошибка складской операции')
                ->body($e->getMessage())
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStocks::route('/'),
        ];
    }
}
