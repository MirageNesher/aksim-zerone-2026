<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WarehouseResource\Pages;
use App\Models\User;
use App\Models\Warehouse;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Склад';

    protected static ?string $navigationLabel = 'Склады';

    protected static ?string $modelLabel = 'склад';

    protected static ?string $pluralModelLabel = 'Склады';

    protected static ?int $navigationSort = 1;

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
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Название склада')->required()->maxLength(255),
            Forms\Components\TextInput::make('code')->label('Код')->required()->maxLength(32)->unique(ignoreRecord: true),
            Forms\Components\Select::make('city_id')->label('Город')->relationship('city', 'name')->searchable()->preload()->nullable(),
            Forms\Components\TextInput::make('phone')->label('Телефон')->maxLength(32),
            Forms\Components\TextInput::make('address')->label('Адрес')->maxLength(255)->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->label('Активен')->default(true),
            Forms\Components\Toggle::make('is_default')->label('Основной склад')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('code')->label('Код')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('city.name')->label('Город')->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('address')->label('Адрес')->limit(40)->placeholder('—'),
                Tables\Columns\TextColumn::make('stocks_count')->label('Позиций')->counts('stocks')->sortable(),
                Tables\Columns\IconColumn::make('is_default')->label('Основной')->boolean(),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Активность'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageWarehouses::route('/'),
        ];
    }
}
