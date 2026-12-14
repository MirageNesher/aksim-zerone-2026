<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceResource\Pages;
use App\Filament\Support\AdminFormats;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ServiceResource extends BaseAdminOrReadOnlyManagerResource
{
    protected static ?string $model = Service::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationGroup = 'Каталог';

    protected static ?string $navigationLabel = 'Услуги';

    protected static ?string $modelLabel = 'услугу';

    protected static ?string $pluralModelLabel = 'Услуги';

    protected static ?int $navigationSort = 9;

    public static function form(Form $form): Form
    {
        return $form->schema([
            static::nameWithAutoSlug('Название услуги'),
            static::uniqueSlugField(),
            Forms\Components\TextInput::make('price')
                ->label('Стоимость')
                ->numeric()
                ->suffix('₸')
                ->minValue(0)
                ->required(),
            Forms\Components\Select::make('price_type')
                ->label('Тип расчёта')
                ->options([
                    'fixed' => 'Фиксированная',
                    'percent' => 'Процент от цены',
                    'per_floor' => 'За этаж',
                ])
                ->default('fixed')
                ->required(),
            Forms\Components\TextInput::make('sort_order')
                ->label('Сортировка')
                ->numeric()
                ->default(0),
            Forms\Components\Toggle::make('is_active')
                ->label('Активна')
                ->default(true),
            Forms\Components\Textarea::make('description')
                ->label('Описание')
                ->rows(3)
                ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_type')->label('Тип расчёта')->badge(),
                Tables\Columns\IconColumn::make('is_active')->label('Активна')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('Порядок')->sortable(),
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
            'index' => Pages\ManageServices::route('/'),
        ];
    }
}
