<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Filament\Support\AdminFormats;
use App\Models\City;
use App\Models\District;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Delivery\DeliveryProviderInterface;
use App\Services\Order\OrderWorkflowService;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Support\ActivityLogger;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Throwable;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Заказы';

    protected static ?string $navigationLabel = 'Заказы';

    protected static ?string $modelLabel = 'заказ';

    protected static ?string $pluralModelLabel = 'Заказы';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = Order::where('status', Order::STATUS_NEW)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canViewAny(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_STOREKEEPER) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false;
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

    public static function canTransitionTo(string $targetStatus): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStorekeeper()) {
            return in_array($targetStatus, [
                Order::STATUS_ASSEMBLING,
                Order::STATUS_SHIPPED,
            ], true);
        }

        if ($user->isManager()) {
            return in_array($targetStatus, [
                Order::STATUS_AWAITING_PAYMENT,
                Order::STATUS_CONFIRMED,
                Order::STATUS_ASSEMBLING,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERED,
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
                Order::STATUS_RETURNED,
            ], true);
        }

        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Покупатель и оплата')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Аккаунт покупателя (необязательно)')
                            ->options(fn () => User::where('role', User::ROLE_CUSTOMER)
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"]))
                            ->searchable()
                            ->nullable()
                            ->live()
                            ->hiddenOn('edit')
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (! $state) {
                                    return;
                                }
                                $user = User::with('addresses')->find($state);
                                if (! $user) {
                                    return;
                                }
                                $set('customer_name', $user->name);
                                $set('customer_phone', $user->phone);
                                $set('customer_email', $user->email);

                                $address = $user->addresses->firstWhere('is_default', true) ?? $user->addresses->first();
                                if ($address) {
                                    $set('city_id', $address->city_id);
                                    $set('district_id', $address->district_id);
                                    $set('street', $address->street);
                                    $set('building', $address->building);
                                    $set('apartment', $address->apartment);
                                    $set('floor', $address->floor);
                                    $set('has_elevator', $address->has_elevator);
                                }
                            }),
                        Forms\Components\TextInput::make('customer_name')
                            ->label('ФИО получателя')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('customer_phone')
                            ->label('Телефон')
                            ->required()
                            ->maxLength(32),
                        Forms\Components\TextInput::make('customer_email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\Select::make('payment_method')
                            ->label('Способ оплаты')
                            ->options([
                                'online' => 'Онлайн-оплата (FakePay)',
                                'cash_on_delivery' => 'При получении',
                            ])
                            ->default('cash_on_delivery')
                            ->required()
                            ->live()
                            ->hiddenOn('edit'),
                        Forms\Components\Select::make('delivery_method')
                            ->label('Способ доставки')
                            ->options([
                                'courier' => 'Курьерская доставка',
                                'pickup' => 'Самовывоз со склада',
                            ])
                            ->default('courier')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if ($state === 'pickup') {
                                    $set('delivery_cost', 0);
                                }
                            })
                            ->hiddenOn('edit'),
                        Forms\Components\Toggle::make('auto_confirm')
                            ->label('Сразу подтвердить заказ')
                            ->default(true)
                            ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && $get('payment_method') === 'cash_on_delivery'),
                    ]),

                Forms\Components\Section::make('Адрес доставки')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('city_id')
                            ->label('Город')
                            ->options(fn () => City::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id'))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                $set('district_id', null);
                                if ($get('delivery_method') === 'pickup') {
                                    $set('delivery_cost', 0);

                                    return;
                                }
                                $city = $state ? City::find($state) : null;
                                if ($city) {
                                    $set('delivery_cost', (float) $city->delivery_base_price);
                                }
                            })
                            ->hiddenOn('edit'),
                        Forms\Components\Select::make('district_id')
                            ->label('Район')
                            ->options(fn (Get $get) => $get('city_id')
                                ? District::where('city_id', $get('city_id'))->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')
                                : [])
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                if ($get('delivery_method') === 'pickup') {
                                    $set('delivery_cost', 0);

                                    return;
                                }
                                $district = $state ? District::find($state) : null;
                                if ($district && $district->delivery_price !== null) {
                                    $set('delivery_cost', (float) $district->delivery_price);
                                }
                            })
                            ->hiddenOn('edit'),
                        Forms\Components\TextInput::make('delivery_cost')
                            ->label('Стоимость доставки (₸)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->hiddenOn('edit'),
                        Forms\Components\TextInput::make('street')->label('Улица')->maxLength(255),
                        Forms\Components\TextInput::make('building')->label('Дом')->maxLength(64),
                        Forms\Components\TextInput::make('apartment')->label('Квартира / офис')->maxLength(64),
                        Forms\Components\TextInput::make('floor')->label('Этаж')->maxLength(32),
                        Forms\Components\Toggle::make('has_elevator')->label('Есть лифт'),
                        Forms\Components\Textarea::make('delivery_comment')
                            ->label('Комментарий к доставке')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Внутренние заметки менеджера')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Позиции заказа')
                    ->hiddenOn('edit')
                    ->schema([
                        Forms\Components\Select::make('promo_code_id')
                            ->label('Промокод')
                            ->relationship('promoCode', 'code', fn (Builder $query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Repeater::make('order_items')
                            ->label('Товары')
                            ->required()
                            ->minItems(1)
                            ->defaultItems(1)
                            ->columns(3)
                            ->schema([
                                Forms\Components\Select::make('product_variant_id')
                                    ->label('Товар / Вариант')
                                    ->options(fn () => ProductVariant::with('product')
                                        ->where('is_active', true)
                                        ->get()
                                        ->mapWithKeys(fn (ProductVariant $v) => [
                                            $v->id => ($v->product?->name ?? 'Товар') . " — {$v->name} ({$v->sku}) · " . AdminFormats::money($v->price),
                                        ]))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Set $set): void {
                                        if (! $state) {
                                            return;
                                        }
                                        $variant = ProductVariant::find($state);
                                        if ($variant) {
                                            $set('price', (float) $variant->price);
                                        }
                                    })
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Количество')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                                Forms\Components\TextInput::make('price')
                                    ->label('Цена за ед. (₸)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Основная информация о заказе')
                    ->columns(4)
                    ->schema([
                        Infolists\Components\TextEntry::make('order_number')
                            ->label('Номер заказа')
                            ->weight('bold')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Статус заказа')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => AdminFormats::orderStatusLabel($state))
                            ->color(fn (?string $state): string => AdminFormats::orderStatusColor($state)),
                        Infolists\Components\TextEntry::make('payment_status')
                            ->label('Статус оплаты')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => AdminFormats::paymentStatusLabel($state))
                            ->color(fn (?string $state): string => AdminFormats::paymentStatusColor($state)),
                        Infolists\Components\TextEntry::make('delivery_status')
                            ->label('Статус доставки')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => AdminFormats::deliveryStatusLabel($state))
                            ->color(fn (?string $state): string => AdminFormats::deliveryStatusColor($state)),
                        Infolists\Components\TextEntry::make('payment_method')
                            ->label('Способ оплаты')
                            ->formatStateUsing(fn (?string $state): string => $state === 'online' ? 'Онлайн (FakePay)' : 'При получении'),
                        Infolists\Components\TextEntry::make('delivery_method')
                            ->label('Способ доставки')
                            ->formatStateUsing(fn (?string $state): string => $state === 'pickup' ? 'Самовывоз' : 'Курьер'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Оформлен')
                            ->dateTime('d.m.Y H:i'),
                        Infolists\Components\TextEntry::make('paid_at')
                            ->label('Оплачен')
                            ->dateTime('d.m.Y H:i')
                            ->placeholder('—'),
                    ]),

                Infolists\Components\Section::make('Получатель и адрес доставки')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('customer_name')->label('ФИО'),
                        Infolists\Components\TextEntry::make('customer_phone')->label('Телефон'),
                        Infolists\Components\TextEntry::make('customer_email')->label('Email')->placeholder('—'),
                        Infolists\Components\TextEntry::make('city_name')->label('Город')->placeholder('—'),
                        Infolists\Components\TextEntry::make('district_name')->label('Район')->placeholder('—'),
                        Infolists\Components\TextEntry::make('street')
                            ->label('Адрес')
                            ->formatStateUsing(fn (Order $record): string => collect([
                                $record->street,
                                $record->building ? 'д. ' . $record->building : null,
                                $record->apartment ? 'кв. ' . $record->apartment : null,
                                $record->floor ? 'эт. ' . $record->floor : null,
                            ])->filter()->implode(', ') ?: '—'),
                        Infolists\Components\TextEntry::make('delivery_comment')
                            ->label('Комментарий к доставке')
                            ->placeholder('—')
                            ->columnSpan(2),
                        Infolists\Components\TextEntry::make('notes')
                            ->label('Заметки менеджера')
                            ->placeholder('—'),
                    ]),

                Infolists\Components\Section::make('Финансовая сводка')
                    ->columns(5)
                    ->schema([
                        Infolists\Components\TextEntry::make('subtotal')
                            ->label('Товары')
                            ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                        Infolists\Components\TextEntry::make('services_cost')
                            ->label('Услуги')
                            ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                        Infolists\Components\TextEntry::make('discount_amount')
                            ->label('Скидка')
                            ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                        Infolists\Components\TextEntry::make('delivery_cost')
                            ->label('Доставка')
                            ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                        Infolists\Components\TextEntry::make('total')
                            ->label('Итого')
                            ->weight('bold')
                            ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                    ]),

                Infolists\Components\Section::make('Состав заказа')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->columns(6)
                            ->schema([
                                Infolists\Components\TextEntry::make('product_name')->label('Товар')->columnSpan(2),
                                Infolists\Components\TextEntry::make('variant_name')->label('Вариант')->placeholder('—'),
                                Infolists\Components\TextEntry::make('sku')->label('SKU'),
                                Infolists\Components\TextEntry::make('quantity')->label('Кол-во'),
                                Infolists\Components\TextEntry::make('total')
                                    ->label('Сумма')
                                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state)),
                            ]),
                    ]),

                Infolists\Components\Section::make('История статусов')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('statusHistory')
                            ->label('')
                            ->columns(5)
                            ->schema([
                                Infolists\Components\TextEntry::make('created_at')
                                    ->label('Дата')
                                    ->dateTime('d.m.Y H:i'),
                                Infolists\Components\TextEntry::make('from_status')
                                    ->label('Был')
                                    ->formatStateUsing(fn (?string $state): string => AdminFormats::orderStatusLabel($state)),
                                Infolists\Components\TextEntry::make('to_status')
                                    ->label('Стал')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state): string => AdminFormats::orderStatusLabel($state))
                                    ->color(fn (?string $state): string => AdminFormats::orderStatusColor($state)),
                                Infolists\Components\TextEntry::make('changedBy.name')
                                    ->label('Сотрудник')
                                    ->placeholder('Система'),
                                Infolists\Components\TextEntry::make('comment')
                                    ->label('Комментарий')
                                    ->placeholder('—'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Номер')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Покупатель')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer_phone')
                    ->label('Телефон')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::orderStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::orderStatusColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Оплата')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::paymentStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::paymentStatusColor($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('delivery_status')
                    ->label('Доставка')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdminFormats::deliveryStatusLabel($state))
                    ->color(fn (?string $state): string => AdminFormats::deliveryStatusColor($state))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('total')
                    ->label('Сумма')
                    ->formatStateUsing(fn ($state): string => AdminFormats::money($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->label('Удалён')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус заказа')
                    ->options(OrderWorkflowService::STATUS_LABELS),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Статус оплаты')
                    ->options([
                        Payment::STATUS_PENDING => 'Ожидает',
                        Payment::STATUS_REQUIRES_3DS => 'Ожидает 3DS',
                        Payment::STATUS_PAID => 'Оплачен',
                        Payment::STATUS_FAILED => 'Ошибка',
                        Payment::STATUS_PARTIALLY_REFUNDED => 'Частичный возврат',
                        Payment::STATUS_REFUNDED => 'Возвращён',
                    ]),
                Tables\Filters\SelectFilter::make('delivery_method')
                    ->label('Доставка')
                    ->options([
                        'courier' => 'Курьер',
                        'pickup' => 'Самовывоз',
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('print_invoice')
                    ->label('Накладная')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Order $record): string => route('admin.orders.invoice', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\ActionGroup::make(array_merge(
                    static::buildTableTransitionActions(),
                    [
                        static::makeTableFakeShipmentAction(),
                        static::makeTableFakeRefundAction(),
                    ]
                ))->label('Действия'),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<int, Actions\Action>
     */
    public static function buildPageTransitionActions(): array
    {
        $actions = [];
        foreach (OrderWorkflowService::STATUS_LABELS as $targetStatus => $label) {
            $actions[] = Actions\Action::make("transition_{$targetStatus}")
                ->label("→ {$label}")
                ->color(AdminFormats::orderStatusColor($targetStatus))
                ->icon('heroicon-o-arrow-right-circle')
                ->visible(fn (Order $record): bool => app(OrderWorkflowService::class)->canTransition($record->status, $targetStatus)
                    && static::canTransitionTo($targetStatus))
                ->requiresConfirmation()
                ->modalHeading("Перевести заказ в статус «{$label}»?")
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label('Комментарий к смене статуса')
                        ->rows(2),
                ])
                ->action(function (Order $record, array $data) use ($targetStatus, $label): void {
                    static::executeTransition($record, $targetStatus, $label, $data['comment'] ?? null);
                });
        }

        return $actions;
    }

    /**
     * @return array<int, Tables\Actions\Action>
     */
    public static function buildTableTransitionActions(): array
    {
        $actions = [];
        foreach (OrderWorkflowService::STATUS_LABELS as $targetStatus => $label) {
            $actions[] = Tables\Actions\Action::make("transition_{$targetStatus}")
                ->label("Перевести: {$label}")
                ->color(AdminFormats::orderStatusColor($targetStatus))
                ->icon('heroicon-o-arrow-right-circle')
                ->visible(fn (Order $record): bool => app(OrderWorkflowService::class)->canTransition($record->status, $targetStatus)
                    && static::canTransitionTo($targetStatus))
                ->requiresConfirmation()
                ->modalHeading("Перевести заказ в статус «{$label}»?")
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label('Комментарий')
                        ->rows(2),
                ])
                ->action(function (Order $record, array $data) use ($targetStatus, $label): void {
                    static::executeTransition($record, $targetStatus, $label, $data['comment'] ?? null);
                });
        }

        return $actions;
    }

    public static function makePageFakeShipmentAction(): Actions\Action
    {
        return Actions\Action::make('create_fake_shipment')
            ->label('Создать фейк-отправку')
            ->icon('heroicon-o-truck')
            ->color('info')
            ->visible(fn (Order $record): bool => static::canCreateShipment($record))
            ->requiresConfirmation()
            ->action(fn (Order $record) => static::executeFakeShipment($record));
    }

    public static function makeTableFakeShipmentAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('create_fake_shipment')
            ->label('Создать фейк-отправку')
            ->icon('heroicon-o-truck')
            ->color('info')
            ->visible(fn (Order $record): bool => static::canCreateShipment($record))
            ->requiresConfirmation()
            ->action(fn (Order $record) => static::executeFakeShipment($record));
    }

    public static function makePageFakeRefundAction(): Actions\Action
    {
        return Actions\Action::make('create_fake_refund')
            ->label('Оформить фейк-возврат')
            ->icon('heroicon-o-receipt-refund')
            ->color('danger')
            ->visible(fn (Order $record): bool => static::canCreateRefund($record))
            ->form(fn (Order $record): array => static::refundForm($record))
            ->action(fn (Order $record, array $data) => static::executeFakeRefund($record, $data));
    }

    public static function makeTableFakeRefundAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('create_fake_refund')
            ->label('Оформить фейк-возврат')
            ->icon('heroicon-o-receipt-refund')
            ->color('danger')
            ->visible(fn (Order $record): bool => static::canCreateRefund($record))
            ->form(fn (Order $record): array => static::refundForm($record))
            ->action(fn (Order $record, array $data) => static::executeFakeRefund($record, $data));
    }

    private static function canCreateShipment(Order $record): bool
    {
        if (! (Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_STOREKEEPER) ?? false)) {
            return false;
        }

        if (in_array($record->status, [Order::STATUS_CANCELLED, Order::STATUS_RETURNED], true)) {
            return false;
        }

        return ! $record->shipments()->whereNotNull('tracking_number')->exists();
    }

    private static function canCreateRefund(Order $record): bool
    {
        if (! (Auth::user()?->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER) ?? false)) {
            return false;
        }

        return $record->payments()
            ->whereIn('status', [Payment::STATUS_PAID, Payment::STATUS_PARTIALLY_REFUNDED])
            ->exists();
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    private static function refundForm(Order $record): array
    {
        $payment = $record->payments()
            ->whereIn('status', [Payment::STATUS_PAID, Payment::STATUS_PARTIALLY_REFUNDED])
            ->latest()
            ->first();

        $available = $payment
            ? round((float) $payment->amount - (float) ($payment->refund_amount ?? 0), 2)
            : 0.0;

        return [
            Forms\Components\TextInput::make('amount')
                ->label('Сумма возврата (₸)')
                ->numeric()
                ->required()
                ->minValue(1)
                ->maxValue($available > 0 ? $available : null)
                ->default($available),
            Forms\Components\TextInput::make('reason')
                ->label('Причина возврата')
                ->default('Возврат оформлен через админ-панель')
                ->required(),
        ];
    }

    private static function executeTransition(Order $record, string $targetStatus, string $label, ?string $comment): void
    {
        try {
            $oldStatus = $record->status;
            app(OrderWorkflowService::class)->transition(
                $record,
                $targetStatus,
                Auth::user(),
                $comment ?: null
            );

            ActivityLogger::log(
                'order.status_changed',
                $record,
                "Заказ {$record->order_number}: {$oldStatus} → {$targetStatus}",
                ['status' => $oldStatus],
                ['status' => $targetStatus, 'comment' => $comment],
            );

            Notification::make()
                ->success()
                ->title("Статус заказа обновлён: {$label}")
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->danger()
                ->title('Ошибка смены статуса')
                ->body($e->getMessage())
                ->send();
        }
    }

    private static function executeFakeShipment(Order $record): void
    {
        $result = app(DeliveryProviderInterface::class)->createShipment($record);

        if ($result['success'] ?? false) {
            ActivityLogger::log(
                'order.shipment_created',
                $record,
                "Создана фейк-отправка {$result['tracking_number']} для заказа {$record->order_number}"
            );

            Notification::make()
                ->success()
                ->title('Фейк-отправка создана')
                ->body("Трек-номер: {$result['tracking_number']}")
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title('Не удалось создать отправку')
                ->body($result['message'] ?? 'Ошибка сервиса доставки')
                ->send();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function executeFakeRefund(Order $record, array $data): void
    {
        $payment = $record->payments()
            ->whereIn('status', [Payment::STATUS_PAID, Payment::STATUS_PARTIALLY_REFUNDED])
            ->latest()
            ->first();

        if (! $payment) {
            Notification::make()->danger()->title('Оплаченный платёж не найден')->send();

            return;
        }

        $result = app(PaymentGatewayInterface::class)->refund(
            $payment,
            isset($data['amount']) ? (float) $data['amount'] : null,
            $data['reason'] ?? null
        );

        if ($result['success'] ?? false) {
            ActivityLogger::log(
                'order.payment_refunded',
                $record,
                "Оформлен фейк-возврат по заказу {$record->order_number} на сумму " . AdminFormats::money($result['refunded_delta'] ?? 0)
            );

            Notification::make()
                ->success()
                ->title($result['message'] ?? 'Возврат выполнен')
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title('Ошибка возврата')
                ->body($result['message'] ?? 'Не удалось выполнить возврат')
                ->send();
        }
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PaymentsRelationManager::class,
            RelationManagers\ShipmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
