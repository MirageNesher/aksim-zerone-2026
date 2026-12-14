<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Filament\Support\AdminFormats;
use App\Models\Review;
use App\Models\User;
use App\Services\Support\ActivityLogger;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Маркетинг и контент';

    protected static ?string $navigationLabel = 'Отзывы';

    protected static ?string $modelLabel = 'отзыв';

    protected static ?string $pluralModelLabel = 'Модерация отзывов';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = Review::where('status', Review::STATUS_PENDING)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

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
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('product_id')
                ->label('Товар')
                ->relationship('product', 'name')
                ->disabled(),
            Forms\Components\TextInput::make('author_name')->label('Автор')->required(),
            Forms\Components\Select::make('rating')
                ->label('Оценка')
                ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Статус модерации')
                ->options([
                    Review::STATUS_PENDING => 'На модерации',
                    Review::STATUS_APPROVED => 'Одобрен',
                    Review::STATUS_REJECTED => 'Отклонён',
                ])
                ->required(),
            Forms\Components\Toggle::make('is_verified_purchase')->label('Покупатель товара'),
            Forms\Components\Textarea::make('pros')->label('Достоинства')->rows(2)->columnSpanFull(),
            Forms\Components\Textarea::make('cons')->label('Недостатки')->rows(2)->columnSpanFull(),
            Forms\Components\Textarea::make('comment')->label('Комментарий')->rows(3)->required()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Товар')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('author_name')
                    ->label('Автор')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('rating')
                    ->label('Оценка')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state) . str_repeat('☆', max(0, 5 - $state)))
                    ->color('warning')
                    ->sortable(),
                Tables\Columns\TextColumn::make('comment')
                    ->label('Отзыв')
                    ->limit(45)
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_verified_purchase')
                    ->label('Покупатель')
                    ->boolean(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::reviewStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::reviewStatusColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('moderator.name')
                    ->label('Модератор')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        Review::STATUS_PENDING => 'На модерации',
                        Review::STATUS_APPROVED => 'Одобрен',
                        Review::STATUS_REJECTED => 'Отклонён',
                    ]),
                Tables\Filters\SelectFilter::make('rating')
                    ->label('Оценка')
                    ->options([5 => '5 ★', 4 => '4 ★', 3 => '3 ★', 2 => '2 ★', 1 => '1 ★']),
                Tables\Filters\TernaryFilter::make('is_verified_purchase')->label('Покупатель товара'),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Одобрить')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Review $record): bool => $record->status !== Review::STATUS_APPROVED)
                    ->action(function (Review $record): void {
                        static::moderate($record, Review::STATUS_APPROVED);
                        Notification::make()->success()->title('Отзыв одобрен')->send();
                    }),
                Tables\Actions\Action::make('reject')
                    ->label('Отклонить')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Review $record): bool => $record->status !== Review::STATUS_REJECTED)
                    ->action(function (Review $record): void {
                        static::moderate($record, Review::STATUS_REJECTED);
                        Notification::make()->warning()->title('Отзыв отклонён')->send();
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('approve_selected')
                        ->label('Одобрить выбранные')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (EloquentCollection $records): void {
                            $records->each(fn (Review $review) => static::moderate($review, Review::STATUS_APPROVED));
                            Notification::make()->success()->title('Выбранные отзывы одобрены')->send();
                        }),
                    Tables\Actions\BulkAction::make('reject_selected')
                        ->label('Отклонить выбранные')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(function (EloquentCollection $records): void {
                            $records->each(fn (Review $review) => static::moderate($review, Review::STATUS_REJECTED));
                            Notification::make()->warning()->title('Выбранные отзывы отклонены')->send();
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function moderate(Review $review, string $status): void
    {
        $review->update([
            'status' => $status,
            'moderated_by' => Auth::id(),
            'moderated_at' => now(),
        ]);

        if ($review->product) {
            $approvedQuery = $review->product->reviews()->where('status', Review::STATUS_APPROVED);
            $count = (int) (clone $approvedQuery)->count();
            $avg = $count > 0 ? round((float) (clone $approvedQuery)->avg('rating'), 2) : 0.0;

            $review->product->update([
                'reviews_count' => $count,
                'rating_avg' => $avg,
            ]);
        }

        ActivityLogger::log('review.moderated', $review, "Отзыв #{$review->id} переведён в статус {$status}");
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageReviews::route('/'),
        ];
    }
}
