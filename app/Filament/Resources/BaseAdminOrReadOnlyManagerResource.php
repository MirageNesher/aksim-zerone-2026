<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

abstract class BaseAdminOrReadOnlyManagerResource extends Resource
{
    public static function canViewAny(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false;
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

    public static function canRestore(Model $record): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canRestoreAny(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canForceDelete(Model $record): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canForceDeleteAny(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    protected static function nameWithAutoSlug(string $label = 'Название'): TextInput
    {
        return TextInput::make('name')
            ->label($label)
            ->required()
            ->maxLength(255)
            ->live(onBlur: true)
            ->afterStateUpdated(function (?string $state, Set $set, ?string $operation): void {
                if ($operation === 'create' && filled($state)) {
                    $set('slug', Str::slug($state));
                }
            });
    }

    protected static function uniqueSlugField(): TextInput
    {
        return TextInput::make('slug')
            ->label('ЧПУ (slug)')
            ->required()
            ->maxLength(255)
            ->unique(ignoreRecord: true);
    }
}
