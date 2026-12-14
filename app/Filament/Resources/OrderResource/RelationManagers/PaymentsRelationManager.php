<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Filament\Support\AdminFormats;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Платежи';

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
                Tables\Columns\TextColumn::make('transaction_id')->label('Транзакция')->copyable(),
                Tables\Columns\TextColumn::make('method')->label('Метод'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::paymentStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::paymentStatusColor($state)),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Сумма')
                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                Tables\Columns\TextColumn::make('refund_amount')
                    ->label('Возвращено')
                    ->formatStateUsing(fn ($state): string => $state ? AdminFormats::money($state) : '—'),
                Tables\Columns\TextColumn::make('card_last4')->label('Карта')->formatStateUsing(fn ($state, $record) => $state ? "{$record->card_brand} •••• {$state}" : '—'),
                Tables\Columns\TextColumn::make('paid_at')->label('Оплачен')->dateTime('d.m.Y H:i')->placeholder('—'),
            ]);
    }
}
