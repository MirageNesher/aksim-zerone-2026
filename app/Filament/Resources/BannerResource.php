<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Маркетинг и контент';

    protected static ?string $navigationLabel = 'Баннеры';

    protected static ?string $modelLabel = 'баннер';

    protected static ?string $pluralModelLabel = 'Баннеры';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDeleteAny(): bool
    {
        return static::canViewAny();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->label('Заголовок')->required()->maxLength(255),
            Forms\Components\TextInput::make('subtitle')->label('Подзаголовок')->maxLength(255),
            Forms\Components\Select::make('position')
                ->label('Позиция')
                ->options([
                    'hero' => 'Главный слайдер (Hero)',
                    'promo' => 'Промо-блок',
                    'sidebar' => 'Боковой баннер',
                ])
                ->default('hero')
                ->required(),
            Forms\Components\TextInput::make('link_url')->label('Ссылка (URL)')->maxLength(255),
            Forms\Components\TextInput::make('button_text')->label('Текст кнопки')->maxLength(64),
            Forms\Components\TextInput::make('sort_order')->label('Сортировка')->numeric()->default(0),
            Forms\Components\DateTimePicker::make('starts_at')->label('Показ с'),
            Forms\Components\DateTimePicker::make('ends_at')->label('Показ по'),
            Forms\Components\FileUpload::make('image_desktop')
                ->label('Изображение (Desktop)')
                ->disk('public')
                ->directory('banners')
                ->image()
                ->maxSize(5120)
                ->required(),
            Forms\Components\FileUpload::make('image_mobile')
                ->label('Изображение (Mobile)')
                ->disk('public')
                ->directory('banners')
                ->image()
                ->maxSize(5120),
            Forms\Components\Toggle::make('is_active')->label('Активен')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image_desktop')->label('Превью')->disk('public'),
                Tables\Columns\TextColumn::make('title')->label('Заголовок')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('position')->label('Позиция')->badge()->sortable(),
                Tables\Columns\TextColumn::make('sort_order')->label('Порядок')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('position')
                    ->label('Позиция')
                    ->options(['hero' => 'Hero', 'promo' => 'Promo', 'sidebar' => 'Sidebar']),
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
            'index' => Pages\ManageBanners::route('/'),
        ];
    }
}
