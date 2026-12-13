<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    protected static ?string $title = 'Сохранённые адреса';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('label')->label('Метка')->placeholder('—'),
                Tables\Columns\TextColumn::make('city.name')->label('Город'),
                Tables\Columns\TextColumn::make('district.name')->label('Район')->placeholder('—'),
                Tables\Columns\TextColumn::make('street')->label('Улица'),
                Tables\Columns\TextColumn::make('building')->label('Дом'),
                Tables\Columns\TextColumn::make('apartment')->label('Кв.')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_default')->label('Основной')->boolean(),
            ]);
    }
}
