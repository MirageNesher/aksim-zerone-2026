<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SettingResource\Pages;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Пользователи и система';

    protected static ?string $navigationLabel = 'Настройки';

    protected static ?string $modelLabel = 'настройку';

    protected static ?string $pluralModelLabel = 'Настройки магазина';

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
            Forms\Components\TextInput::make('key')
                ->label('Ключ')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->disabled(fn (string $operation): bool => $operation === 'edit'),
            Forms\Components\TextInput::make('label')->label('Название')->maxLength(255),
            Forms\Components\Select::make('group')
                ->label('Группа')
                ->options([
                    'general' => 'Общие и реквизиты',
                    'delivery' => 'Тарифы доставки',
                    'orders' => 'Заказы',
                    'payment' => 'Способы оплаты',
                    'notifications' => 'Шаблоны уведомлений',
                    'integrations' => 'Интеграции (демо)',
                ])
                ->default('general')
                ->required(),
            Forms\Components\Select::make('type')
                ->label('Тип')
                ->options([
                    'string' => 'Строка',
                    'integer' => 'Целое число',
                    'decimal' => 'Десятичное число',
                    'boolean' => 'Логическое (true/false)',
                    'text' => 'Текст',
                    'json' => 'JSON',
                ])
                ->default('string')
                ->required(),
            Forms\Components\Textarea::make('value')->label('Значение')->rows(3)->columnSpanFull(),
            Forms\Components\Textarea::make('description')->label('Описание')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('group')
            ->columns([
                Tables\Columns\TextColumn::make('group')->label('Группа')->badge()->sortable(),
                Tables\Columns\TextColumn::make('label')->label('Параметр')->searchable()->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('key')->label('Ключ')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('value')->label('Значение')->limit(50)->searchable(),
                Tables\Columns\TextColumn::make('type')->label('Тип')->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('group')
                    ->label('Группа')
                    ->options([
                        'general' => 'Общие и реквизиты',
                        'delivery' => 'Тарифы доставки',
                        'orders' => 'Заказы',
                        'payment' => 'Способы оплаты',
                        'notifications' => 'Шаблоны уведомлений',
                        'integrations' => 'Интеграции (демо)',
                    ]),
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
            'index' => Pages\ManageSettings::route('/'),
        ];
    }
}
