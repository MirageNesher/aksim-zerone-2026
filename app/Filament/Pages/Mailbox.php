<?php

namespace App\Filament\Pages;

use App\Filament\Support\AdminFormats;
use App\Models\Notification as AppNotification;
use App\Services\Notification\NotificationSenderInterface;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class Mailbox extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'mailbox';

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationGroup = 'Интеграции (демо)';

    protected static ?string $navigationLabel = 'Почтовый ящик';

    protected static ?string $title = 'Почтовый ящик (E-mail и SMS)';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.mailbox';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('send_test_notification')
                ->label('Отправить тест-уведомление')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->form([
                    Forms\Components\Select::make('channel')
                        ->label('Канал')
                        ->options([
                            AppNotification::CHANNEL_EMAIL => 'E-mail',
                            AppNotification::CHANNEL_SMS => 'SMS',
                        ])
                        ->default(AppNotification::CHANNEL_EMAIL)
                        ->required(),
                    Forms\Components\TextInput::make('recipient')
                        ->label('Получатель (email или телефон)')
                        ->required()
                        ->default('client@mebelshop.test'),
                    Forms\Components\TextInput::make('subject')
                        ->label('Тема (для E-mail)')
                        ->default('Тестовое уведомление MebelShop'),
                    Forms\Components\Textarea::make('body')
                        ->label('Текст сообщения')
                        ->required()
                        ->default('Проверка работы демо-почтового ящика MebelShop.'),
                ])
                ->action(function (array $data): void {
                    /** @var NotificationSenderInterface $sender */
                    $sender = app(NotificationSenderInterface::class);
                    $result = $data['channel'] === AppNotification::CHANNEL_SMS
                        ? $sender->sendSms($data['recipient'], $data['body'], ['type' => 'manual_test'])
                        : $sender->sendEmail($data['recipient'], $data['subject'] ?? 'MebelShop', $data['body'], ['type' => 'manual_test']);

                    if ($result['success'] ?? false) {
                        FilamentNotification::make()->success()->title('Уведомление отправлено в Почтовый ящик')->send();
                    } else {
                        FilamentNotification::make()->danger()->title('Ошибка отправки')->body($result['message'] ?? 'Сбой фейк-сервиса')->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AppNotification::query()->with('order'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('channel')
                    ->label('Канал')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::notificationChannelLabel($state))
                    ->color(fn (?string $state): string => $state === AppNotification::CHANNEL_EMAIL ? 'info' : 'warning')
                    ->sortable(),
                Tables\Columns\TextColumn::make('recipient')
                    ->label('Получатель')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject')
                    ->label('Тема')
                    ->placeholder('SMS-сообщение')
                    ->searchable()
                    ->limit(35),
                Tables\Columns\TextColumn::make('body')
                    ->label('Текст')
                    ->limit(55)
                    ->searchable(),
                Tables\Columns\TextColumn::make('order.order_number')
                    ->label('Заказ')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (?string $state): string => AdminFormats::notificationStatusColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Отправлено')
                    ->dateTime('d.m.Y H:i:s')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('channel')
                    ->label('Канал')
                    ->options([
                        AppNotification::CHANNEL_EMAIL => 'E-mail',
                        AppNotification::CHANNEL_SMS => 'SMS',
                        AppNotification::CHANNEL_DATABASE => 'Системное',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        AppNotification::STATUS_SENT => 'Отправлено',
                        AppNotification::STATUS_FAILED => 'Ошибка',
                        AppNotification::STATUS_PENDING => 'В очереди',
                        AppNotification::STATUS_READ => 'Прочитано',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Открыть')
                    ->modalHeading('Просмотр уведомления')
                    ->infolist([
                        Infolists\Components\Grid::make(3)->schema([
                            Infolists\Components\TextEntry::make('channel')
                                ->label('Канал')
                                ->badge()
                                ->formatStateUsing(fn (?string $state): string => AdminFormats::notificationChannelLabel($state)),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Статус')
                                ->badge()
                                ->color(fn (?string $state): string => AdminFormats::notificationStatusColor($state)),
                            Infolists\Components\TextEntry::make('sent_at')
                                ->label('Дата отправки')
                                ->dateTime('d.m.Y H:i:s')
                                ->placeholder('—'),
                            Infolists\Components\TextEntry::make('recipient')->label('Получатель'),
                            Infolists\Components\TextEntry::make('order.order_number')->label('Заказ')->placeholder('—'),
                            Infolists\Components\TextEntry::make('type')->label('Тип события')->placeholder('—'),
                            Infolists\Components\TextEntry::make('subject')
                                ->label('Тема письма')
                                ->placeholder('—')
                                ->columnSpanFull(),
                            Infolists\Components\TextEntry::make('body')
                                ->label('Содержимое сообщения')
                                ->columnSpanFull(),
                            Infolists\Components\TextEntry::make('payload')
                                ->label('Payload (JSON)')
                                ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '—')
                                ->columnSpanFull(),
                        ]),
                    ]),
            ]);
    }
}
