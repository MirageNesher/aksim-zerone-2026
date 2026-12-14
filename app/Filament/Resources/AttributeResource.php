<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttributeResource\Pages;
use App\Models\Attribute;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class AttributeResource extends BaseAdminOrReadOnlyManagerResource
{
    protected static ?string $model = Attribute::class;

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationGroup = 'Каталог';

    protected static ?string $navigationLabel = 'Характеристики';

    protected static ?string $modelLabel = 'характеристику';

    protected static ?string $pluralModelLabel = 'Характеристики';

    protected static ?int $navigationSort = 8;

    public static function form(Form $form): Form
    {
        return $form->schema([
            static::nameWithAutoSlug('Название характеристики'),
            static::uniqueSlugField(),
            Forms\Components\Select::make('type')
                ->label('Тип значения')
                ->options([
                    'string' => 'Строка',
                    'number' => 'Число',
                    'boolean' => 'Да / Нет',
                    'select' => 'Список',
                ])
                ->default('string')
                ->required(),
            Forms\Components\TextInput::make('unit')
                ->label('Единица измерения')
                ->placeholder('см, кг, мес.')
                ->maxLength(32),
            Forms\Components\Toggle::make('is_filterable')
                ->label('Использовать в фильтре')
                ->default(false),
            Forms\Components\TextInput::make('sort_order')
                ->label('Сортировка')
                ->numeric()
                ->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order', fn (): bool => Auth::user()?->isAdmin() ?? false)
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->label('Slug')->searchable(),
                Tables\Columns\TextColumn::make('type')->label('Тип')->badge(),
                Tables\Columns\TextColumn::make('unit')->label('Ед. изм.')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_filterable')->label('Фильтр')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('Порядок')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Тип')
                    ->options([
                        'string' => 'Строка',
                        'number' => 'Число',
                        'boolean' => 'Да / Нет',
                        'select' => 'Список',
                    ]),
                Tables\Filters\TernaryFilter::make('is_filterable')->label('Фильтруемый'),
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
            'index' => Pages\ManageAttributes::route('/'),
        ];
    }
}
