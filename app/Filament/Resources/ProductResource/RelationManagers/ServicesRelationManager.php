<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Filament\Support\AdminFormats;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ServicesRelationManager extends RelationManager
{
    protected static string $relationship = 'services';

    protected static ?string $title = 'Дополнительные услуги';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('price')
                    ->label('Индивидуальная цена (₸)')
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Оставьте пустым, чтобы использовать базовую цену услуги')
                    ->nullable(),
                Forms\Components\Toggle::make('is_required')
                    ->label('Обязательная услуга')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Услуга')->searchable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Базовая цена')
                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                Tables\Columns\TextColumn::make('pivot.price')
                    ->label('Цена для товара')
                    ->formatStateUsing(fn ($state): string => $state !== null ? AdminFormats::money($state) : 'Базовая'),
                Tables\Columns\IconColumn::make('pivot.is_required')
                    ->label('Обязательная')
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->preloadRecordSelect()
                    ->form(fn (Tables\Actions\AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\TextInput::make('price')->label('Индивидуальная цена (₸)')->numeric()->minValue(0)->nullable(),
                        Forms\Components\Toggle::make('is_required')->label('Обязательная')->default(false),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                ]),
            ]);
    }
}
