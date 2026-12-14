<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return array_merge(
            OrderResource::buildPageTransitionActions(),
            [
                OrderResource::makePageFakeShipmentAction(),
                OrderResource::makePageFakeRefundAction(),
                Actions\Action::make('print_invoice')
                    ->label('Печать накладной')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Order $record): string => route('admin.orders.invoice', $record))
                    ->openUrlInNewTab(),
                Actions\EditAction::make(),
            ]
        );
    }
}
