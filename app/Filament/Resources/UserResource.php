<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Filament\Support\AdminFormats;
use App\Models\User;
use App\Services\Support\ActivityLogger;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Пользователи и система';

    protected static ?string $navigationLabel = 'Пользователи';

    protected static ?string $modelLabel = 'пользователя';

    protected static ?string $pluralModelLabel = 'Пользователи';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false;
    }

    public static function canView(Model $record): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isManager() && $record instanceof User && $record->role === User::ROLE_CUSTOMER;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return static::canView($record);
    }

    public static function canDelete(Model $record): bool
    {
        $user = Auth::user();

        return ($user?->isAdmin() ?? false) && $record->getKey() !== $user?->id;
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (Auth::user()?->isManager()) {
            $query->where('role', User::ROLE_CUSTOMER);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $isAdmin = Auth::user()?->isAdmin() ?? false;

        return $form
            ->schema([
                Forms\Components\Section::make('Профиль пользователя')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('ФИО')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Телефон')
                            ->maxLength(32),
                        Forms\Components\Select::make('role')
                            ->label('Роль')
                            ->options($isAdmin ? [
                                User::ROLE_CUSTOMER => 'Покупатель',
                                User::ROLE_MANAGER => 'Менеджер',
                                User::ROLE_STOREKEEPER => 'Кладовщик',
                                User::ROLE_ADMIN => 'Администратор',
                            ] : [
                                User::ROLE_CUSTOMER => 'Покупатель',
                            ])
                            ->default(User::ROLE_CUSTOMER)
                            ->disabled(! $isAdmin)
                            ->dehydrated()
                            ->required(),
                        Forms\Components\TextInput::make('password')
                            ->label('Пароль')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->minLength(6),
                        Forms\Components\TextInput::make('bonus_points')
                            ->label('Бонусные баллы')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('ФИО')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone')->label('Телефон')->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('role')
                    ->label('Роль')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::roleLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::roleColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Заказов')
                    ->counts('orders')
                    ->sortable(),
                Tables\Columns\TextColumn::make('bonus_points')
                    ->label('Бонусы')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
                Tables\Columns\TextColumn::make('locked_until')
                    ->label('Блокировка до')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Регистрация')
                    ->dateTime('d.m.Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('Роль')
                    ->options([
                        User::ROLE_ADMIN => 'Администратор',
                        User::ROLE_MANAGER => 'Менеджер',
                        User::ROLE_STOREKEEPER => 'Кладовщик',
                        User::ROLE_CUSTOMER => 'Покупатель',
                    ])
                    ->visible(fn (): bool => Auth::user()?->isAdmin() ?? false),
                Tables\Filters\TernaryFilter::make('is_active')->label('Активность'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('unlock')
                    ->label('Разблокировать')
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->visible(fn (User $record): bool => $record->locked_until !== null && $record->locked_until->isFuture())
                    ->action(function (User $record): void {
                        $record->update([
                            'locked_until' => null,
                            'failed_login_attempts' => 0,
                        ]);
                        ActivityLogger::log('user.unlocked', $record, "Снята блокировка входа для {$record->email}");
                        Notification::make()->success()->title('Пользователь разблокирован')->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OrdersRelationManager::class,
            RelationManagers\AddressesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
