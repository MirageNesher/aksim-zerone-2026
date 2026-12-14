<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromoCodeResource\Pages;
use App\Filament\Support\AdminFormats;
use App\Models\PromoCode;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Маркетинг и контент';

    protected static ?string $navigationLabel = 'Промокоды';

    protected static ?string $modelLabel = 'промокод';

    protected static ?string $pluralModelLabel = 'Промокоды';

    protected static ?int $navigationSort = 1;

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
            Forms\Components\TextInput::make('code')
                ->label('Код промокода')
                ->required()
                ->maxLength(64)
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (string $state): string => strtoupper(trim($state))),
            Forms\Components\Select::make('type')
                ->label('Тип скидки')
                ->options([
                    PromoCode::TYPE_PERCENT => 'Процент (%)',
                    PromoCode::TYPE_FIXED => 'Фиксированная сумма (₸)',
                ])
                ->default(PromoCode::TYPE_PERCENT)
                ->required(),
            Forms\Components\TextInput::make('value')
                ->label('Размер скидки')
                ->numeric()
                ->minValue(0)
                ->required(),
            Forms\Components\TextInput::make('min_order_amount')
                ->label('Минимальная сумма заказа (₸)')
                ->numeric()
                ->minValue(0)
                ->default(0),
            Forms\Components\TextInput::make('max_discount_amount')
                ->label('Максимальная скидка (₸)')
                ->numeric()
                ->minValue(0)
                ->nullable(),
            Forms\Components\TextInput::make('usage_limit')
                ->label('Лимит использований')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->nullable(),
            Forms\Components\DateTimePicker::make('starts_at')->label('Действует с'),
            Forms\Components\DateTimePicker::make('expires_at')->label('Действует до'),
            Forms\Components\Toggle::make('is_active')->label('Активен')->default(true),
            Forms\Components\Textarea::make('description')->label('Описание')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Код')->searchable()->sortable()->weight('bold')->copyable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === PromoCode::TYPE_PERCENT ? 'Процент' : 'Фикс'),
                Tables\Columns\TextColumn::make('value')
                    ->label('Скидка')
                    ->formatStateUsing(fn ($state, PromoCode $record): string => $record->type === PromoCode::TYPE_PERCENT
                        ? rtrim(rtrim((string) $state, '0'), '.') . '%'
                        : AdminFormats::money($state)),
                Tables\Columns\TextColumn::make('min_order_amount')
                    ->label('Мин. сумма')
                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                Tables\Columns\TextColumn::make('used_count')
                    ->label('Использовано')
                    ->formatStateUsing(fn ($state, PromoCode $record): string => $record->usage_limit ? "{$state} / {$record->usage_limit}" : (string) $state),
                Tables\Columns\TextColumn::make('expires_at')->label('Истекает')->dateTime('d.m.Y H:i')->placeholder('Бессрочно'),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Тип')
                    ->options([
                        PromoCode::TYPE_PERCENT => 'Процент',
                        PromoCode::TYPE_FIXED => 'Фикс',
                    ]),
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
            'index' => Pages\ManagePromoCodes::route('/'),
        ];
    }
}
