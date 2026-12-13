<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CollectionResource\Pages;
use App\Models\Collection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CollectionResource extends BaseAdminOrReadOnlyManagerResource
{
    protected static ?string $model = Collection::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Каталог';

    protected static ?string $navigationLabel = 'Коллекции';

    protected static ?string $modelLabel = 'коллекцию';

    protected static ?string $pluralModelLabel = 'Коллекции';

    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form->schema([
            static::nameWithAutoSlug('Название коллекции'),
            static::uniqueSlugField(),
            Forms\Components\FileUpload::make('image')->label('Изображение')->disk('public')->directory('collections')->image()->maxSize(5120),
            Forms\Components\TextInput::make('sort_order')->label('Сортировка')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->label('Активна')->default(true),
            Forms\Components\Textarea::make('description')->label('Описание')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order', fn (): bool => Auth::user()?->isAdmin() ?? false)
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('Фото')->disk('public')->square(),
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->label('Slug')->searchable(),
                Tables\Columns\TextColumn::make('products_count')->label('Товаров')->counts('products')->sortable(),
                Tables\Columns\TextColumn::make('sort_order')->label('Порядок')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Активна')->boolean(),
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
            'index' => Pages\ManageCollections::route('/'),
        ];
    }
}
