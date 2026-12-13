<?php

namespace App\Filament\Resources\CategoryResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AttributesRelationManager extends RelationManager
{
    protected static string $relationship = 'attributes';

    protected static ?string $title = 'Атрибуты категории';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Toggle::make('is_filterable')
                    ->label('Использовать в фильтре')
                    ->default(true),
                Forms\Components\Toggle::make('is_required')
                    ->label('Обязательный')
                    ->default(false),
                Forms\Components\TextInput::make('sort_order')
                    ->label('Сортировка')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Атрибут')->searchable(),
                Tables\Columns\TextColumn::make('unit')->label('Ед. изм.')->placeholder('—'),
                Tables\Columns\IconColumn::make('pivot.is_filterable')->label('Фильтр')->boolean(),
                Tables\Columns\IconColumn::make('pivot.is_required')->label('Обязателен')->boolean(),
                Tables\Columns\TextColumn::make('pivot.sort_order')->label('Порядок'),
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->preloadRecordSelect()
                    ->form(fn (Tables\Actions\AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\Toggle::make('is_filterable')->label('Использовать в фильтре')->default(true),
                        Forms\Components\Toggle::make('is_required')->label('Обязательный')->default(false),
                        Forms\Components\TextInput::make('sort_order')->label('Сортировка')->numeric()->default(0),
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
