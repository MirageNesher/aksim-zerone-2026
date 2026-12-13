<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManufacturerResource\Pages;
use App\Models\Manufacturer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

class ManufacturerResource extends BaseAdminOrReadOnlyManagerResource
{
    protected static ?string $model = Manufacturer::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Каталог';

    protected static ?string $navigationLabel = 'Производители';

    protected static ?string $modelLabel = 'производителя';

    protected static ?string $pluralModelLabel = 'Производители';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            static::nameWithAutoSlug('Название'),
            static::uniqueSlugField(),
            Forms\Components\TextInput::make('country')->label('Страна')->maxLength(255),
            Forms\Components\TextInput::make('website')->label('Сайт')->url()->maxLength(255),
            Forms\Components\FileUpload::make('logo')->label('Логотип')->disk('public')->directory('manufacturers')->image()->maxSize(5120),
            Forms\Components\Toggle::make('is_active')->label('Активен')->default(true),
            Forms\Components\Textarea::make('description')->label('Описание')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                Tables\Columns\ImageColumn::make('logo')->label('Лого')->disk('public')->circular(),
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('country')->label('Страна')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('products_count')->label('Товаров')->counts('products')->sortable(),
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
            'index' => Pages\ManageManufacturers::route('/'),
        ];
    }
}
