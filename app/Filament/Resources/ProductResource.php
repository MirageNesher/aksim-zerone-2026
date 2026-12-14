<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Filament\Support\AdminFormats;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class ProductResource extends BaseAdminOrReadOnlyManagerResource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Каталог';

    protected static ?string $navigationLabel = 'Товары';

    protected static ?string $modelLabel = 'товар';

    protected static ?string $pluralModelLabel = 'Товары';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Карточка товара')
                    ->columnSpanFull()
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Основное')
                            ->icon('heroicon-o-information-circle')
                            ->columns(2)
                            ->schema([
                                static::nameWithAutoSlug('Название товара'),
                                static::uniqueSlugField(),
                                Forms\Components\TextInput::make('sku')
                                    ->label('Артикул (SKU)')
                                    ->required()
                                    ->maxLength(64)
                                    ->unique(ignoreRecord: true),
                                Forms\Components\Select::make('status')
                                    ->label('Статус')
                                    ->options([
                                        Product::STATUS_DRAFT => 'Черновик',
                                        Product::STATUS_ACTIVE => 'Активен',
                                        Product::STATUS_ARCHIVED => 'В архиве',
                                    ])
                                    ->default(Product::STATUS_DRAFT)
                                    ->required(),
                                Forms\Components\Select::make('category_id')
                                    ->label('Категория')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\Select::make('manufacturer_id')
                                    ->label('Производитель')
                                    ->relationship('manufacturer', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                                Forms\Components\Select::make('collection_id')
                                    ->label('Коллекция')
                                    ->relationship('collection', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                                Forms\Components\Fieldset::make('Метки витрины')
                                    ->columns(3)
                                    ->schema([
                                        Forms\Components\Toggle::make('is_hit')->label('Хит продаж'),
                                        Forms\Components\Toggle::make('is_new')->label('Новинка'),
                                        Forms\Components\Toggle::make('is_featured')->label('Рекомендуемый'),
                                    ]),
                                Forms\Components\Textarea::make('short_description')
                                    ->label('Краткое описание')
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Forms\Components\RichEditor::make('description')
                                    ->label('Полное описание')
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Tabs\Tab::make('Цены и габариты')
                            ->icon('heroicon-o-banknotes')
                            ->columns(3)
                            ->schema([
                                Forms\Components\TextInput::make('price')
                                    ->label('Базовая цена')
                                    ->numeric()
                                    ->suffix('₸')
                                    ->minValue(0)
                                    ->required(),
                                Forms\Components\TextInput::make('old_price')
                                    ->label('Старая цена')
                                    ->numeric()
                                    ->suffix('₸')
                                    ->minValue(0)
                                    ->nullable(),
                                Forms\Components\TextInput::make('warranty_months')
                                    ->label('Гарантия (мес.)')
                                    ->numeric()
                                    ->default(12)
                                    ->minValue(0),
                                Forms\Components\TextInput::make('width_cm')
                                    ->label('Ширина (см)')
                                    ->numeric()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('height_cm')
                                    ->label('Высота (см)')
                                    ->numeric()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('depth_cm')
                                    ->label('Глубина (см)')
                                    ->numeric()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('weight_kg')
                                    ->label('Вес (кг)')
                                    ->numeric()
                                    ->minValue(0),
                                Forms\Components\FileUpload::make('dimensions_scheme')
                                    ->label('Схема габаритов')
                                    ->disk('public')
                                    ->directory('products/schemes')
                                    ->image()
                                    ->maxSize(5120)
                                    ->columnSpan(2),
                            ]),

                        Forms\Components\Tabs\Tab::make('Варианты')
                            ->icon('heroicon-o-swatch')
                            ->schema([
                                Forms\Components\Repeater::make('variants')
                                    ->label('Варианты товара (цвет / материал / размер)')
                                    ->relationship()
                                    ->orderColumn('sort_order')
                                    ->defaultItems(0)
                                    ->columns(4)
                                    ->itemLabel(fn (array $state): string => ($state['name'] ?? 'Вариант') . (isset($state['sku']) ? " ({$state['sku']})" : ''))
                                    ->schema([
                                        Forms\Components\TextInput::make('name')
                                            ->label('Название варианта')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpan(2),
                                        Forms\Components\TextInput::make('sku')
                                            ->label('SKU варианта')
                                            ->required()
                                            ->maxLength(64)
                                            ->distinct()
                                            ->unique(ignoreRecord: true),
                                        Forms\Components\TextInput::make('size_label')
                                            ->label('Размер')
                                            ->maxLength(64),
                                        Forms\Components\Select::make('color_id')
                                            ->label('Цвет')
                                            ->relationship('color', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->nullable(),
                                        Forms\Components\Select::make('material_id')
                                            ->label('Материал')
                                            ->relationship('material', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->nullable(),
                                        Forms\Components\TextInput::make('price')
                                            ->label('Цена (₸)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->required(),
                                        Forms\Components\TextInput::make('old_price')
                                            ->label('Старая цена (₸)')
                                            ->numeric()
                                            ->minValue(0),
                                        Forms\Components\TextInput::make('width_cm')->label('Ширина')->numeric(),
                                        Forms\Components\TextInput::make('height_cm')->label('Высота')->numeric(),
                                        Forms\Components\TextInput::make('depth_cm')->label('Глубина')->numeric(),
                                        Forms\Components\TextInput::make('weight_kg')->label('Вес (кг)')->numeric(),
                                        Forms\Components\Toggle::make('is_default')->label('По умолчанию'),
                                        Forms\Components\Toggle::make('is_active')->label('Активен')->default(true),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Изображения')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\Repeater::make('images')
                                    ->label('Галерея изображений')
                                    ->relationship()
                                    ->orderColumn('sort_order')
                                    ->defaultItems(0)
                                    ->columns(3)
                                    ->schema([
                                        Forms\Components\FileUpload::make('path')
                                            ->label('Файл изображения')
                                            ->disk('public')
                                            ->directory('products')
                                            ->image()
                                            ->maxSize(5120)
                                            ->required(),
                                        Forms\Components\TextInput::make('alt')
                                            ->label('Alt-текст')
                                            ->maxLength(255),
                                        Forms\Components\Toggle::make('is_main')
                                            ->label('Главное фото'),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Характеристики')
                            ->icon('heroicon-o-adjustments-horizontal')
                            ->schema([
                                Forms\Components\Repeater::make('attributeValues')
                                    ->label('Значения характеристик')
                                    ->relationship()
                                    ->orderColumn('sort_order')
                                    ->defaultItems(0)
                                    ->columns(2)
                                    ->schema([
                                        Forms\Components\Select::make('attribute_id')
                                            ->label('Характеристика')
                                            ->relationship('attribute', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                        Forms\Components\TextInput::make('value')
                                            ->label('Значение')
                                            ->required()
                                            ->maxLength(255),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Комнаты и SEO')
                            ->icon('heroicon-o-magnifying-glass')
                            ->columns(2)
                            ->schema([
                                Forms\Components\Select::make('rooms')
                                    ->label('Комнаты')
                                    ->relationship('rooms', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('meta_title')
                                    ->label('Meta Title')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('meta_description')
                                    ->label('Meta Description')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAdmin = fn (): bool => Auth::user()?->isAdmin() ?? false;

        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('mainImage.path')
                    ->label('Фото')
                    ->disk('public')
                    ->square(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->limit(35),
                Tables\Columns\TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Категория')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextInputColumn::make('price')
                    ->label('Цена (₸)')
                    ->rules(['required', 'numeric', 'min:0'])
                    ->disabled(fn (): bool => ! $isAdmin())
                    ->sortable(),
                Tables\Columns\TextColumn::make('old_price')
                    ->label('Старая цена')
                    ->formatStateUsing(fn ($state): string => $state ? AdminFormats::money($state) : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::productStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::productStatusColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('variants_count')
                    ->label('Варианты')
                    ->counts('variants')
                    ->sortable(),
                Tables\Columns\TextColumn::make('stocks_sum_quantity')
                    ->label('Остаток')
                    ->sum('stocks', 'quantity')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_hit')
                    ->label('Хит')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_new')
                    ->label('Новинка')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->label('Удалён')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('manufacturer_id')
                    ->label('Производитель')
                    ->relationship('manufacturer', 'name')
                    ->preload(),
                Tables\Filters\SelectFilter::make('collection_id')
                    ->label('Коллекция')
                    ->relationship('collection', 'name')
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        Product::STATUS_DRAFT => 'Черновик',
                        Product::STATUS_ACTIVE => 'Активен',
                        Product::STATUS_ARCHIVED => 'В архиве',
                    ]),
                Tables\Filters\TernaryFilter::make('is_hit')->label('Хит продаж'),
                Tables\Filters\TernaryFilter::make('is_new')->label('Новинка'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Активировать')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible($isAdmin)
                        ->action(function (EloquentCollection $records): void {
                            $records->each->update(['status' => Product::STATUS_ACTIVE]);
                            Notification::make()->success()->title('Товары активированы')->send();
                        }),
                    Tables\Actions\BulkAction::make('archive')
                        ->label('В архив')
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->visible($isAdmin)
                        ->action(function (EloquentCollection $records): void {
                            $records->each->update(['status' => Product::STATUS_ARCHIVED]);
                            Notification::make()->success()->title('Товары перенесены в архив')->send();
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ServicesRelationManager::class,
            RelationManagers\StocksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'view' => Pages\ViewProduct::route('/{record}'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
