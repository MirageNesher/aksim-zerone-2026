<?php

namespace App\Filament\Resources\StockResource\Pages;

use App\Filament\Resources\StockResource;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use App\Services\Support\ActivityLogger;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListStocks extends ListRecords
{
    protected static string $resource = StockResource::class;

    protected function getHeaderActions(): array
    {
        $canManage = fn (): bool => StockResource::canManageStock();

        return [
            Actions\Action::make('incoming_header')
                ->label('Приход на склад')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->visible($canManage)
                ->form(array_merge(StockResource::skuSelectorSchema(), [
                    Forms\Components\TextInput::make('quantity')
                        ->label('Количество')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required(),
                    Forms\Components\TextInput::make('reason')
                        ->label('Основание')
                        ->default('Поступление от поставщика'),
                ]))
                ->action(function (array $data): void {
                    StockResource::runStockOperation(function () use ($data): void {
                        $movement = app(StockService::class)->incoming(
                            warehouseId: (int) $data['warehouse_id'],
                            productId: (int) $data['product_id'],
                            variantId: ! empty($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
                            quantity: (int) $data['quantity'],
                            userId: Auth::id(),
                            reason: $data['reason'] ?? null,
                        );
                        ActivityLogger::log('stock.incoming', $movement, "Приход +{$data['quantity']} шт.");
                    }, 'Приход на склад выполнен');
                }),

            Actions\Action::make('transfer_header')
                ->label('Перемещение')
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->visible($canManage)
                ->form(array_merge(StockResource::skuSelectorSchema(), [
                    Forms\Components\Select::make('target_warehouse_id')
                        ->label('Склад-получатель')
                        ->options(fn () => Warehouse::where('is_active', true)->pluck('name', 'id'))
                        ->required(),
                    Forms\Components\TextInput::make('quantity')
                        ->label('Количество')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required(),
                    Forms\Components\TextInput::make('reason')
                        ->label('Основание')
                        ->default('Перемещение между складами'),
                ]))
                ->action(function (array $data): void {
                    StockResource::runStockOperation(function () use ($data): void {
                        $res = app(StockService::class)->transfer(
                            fromWarehouseId: (int) $data['warehouse_id'],
                            toWarehouseId: (int) $data['target_warehouse_id'],
                            productId: (int) $data['product_id'],
                            variantId: ! empty($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
                            quantity: (int) $data['quantity'],
                            userId: Auth::id(),
                            reason: $data['reason'] ?? null,
                        );
                        ActivityLogger::log('stock.transfer', $res['outgoing'], "Перемещение {$data['quantity']} шт.");
                    }, 'Перемещение выполнено');
                }),
        ];
    }
}
