<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Пользователи и система';

    protected static ?string $navigationLabel = 'Журнал действий';

    protected static ?string $modelLabel = 'запись журнала';

    protected static ?string $pluralModelLabel = 'Журнал действий сотрудников';

    protected static ?int $navigationSort = 2;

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
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Детали действия')
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('created_at')->label('Время')->dateTime('d.m.Y H:i:s'),
                    Infolists\Components\TextEntry::make('user.name')->label('Сотрудник')->placeholder('Система'),
                    Infolists\Components\TextEntry::make('action')->label('Действие')->badge(),
                    Infolists\Components\TextEntry::make('subject_type')->label('Модель')->placeholder('—'),
                    Infolists\Components\TextEntry::make('subject_id')->label('ID объекта')->placeholder('—'),
                    Infolists\Components\TextEntry::make('ip_address')->label('IP-адрес')->placeholder('—'),
                    Infolists\Components\TextEntry::make('description')->label('Описание')->columnSpanFull(),
                    Infolists\Components\TextEntry::make('old_values')
                        ->label('Было')
                        ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '—')
                        ->columnSpanFull(),
                    Infolists\Components\TextEntry::make('new_values')
                        ->label('Стало')
                        ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '—')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Дата')->dateTime('d.m.Y H:i:s')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('Сотрудник')->placeholder('Система')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('action')->label('Действие')->badge()->searchable()->sortable(),
                Tables\Columns\TextColumn::make('description')->label('Описание')->searchable()->limit(55),
                Tables\Columns\TextColumn::make('subject_type')
                    ->label('Объект')
                    ->formatStateUsing(fn (?string $state, ActivityLog $record): string => $state ? class_basename($state) . " #{$record->subject_id}" : '—'),
                Tables\Columns\TextColumn::make('ip_address')->label('IP')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')->label('Сотрудник')->relationship('user', 'name')->searchable(),
                Tables\Filters\SelectFilter::make('action')
                    ->label('Действие')
                    ->options(fn () => ActivityLog::query()->distinct()->pluck('action', 'action')->all()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageActivityLogs::route('/'),
        ];
    }
}
