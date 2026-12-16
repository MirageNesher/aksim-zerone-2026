@extends('layouts.app')

@section('title', 'Отслеживание заказа — MebelShop')

@section('content')
@php
    $statusTitles = [
        'pending' => 'Ожидает оплаты',
        'awaiting_payment' => 'Ожидает оплаты',
        'paid' => 'Оплачен (FakePay)',
        'processing' => 'Комплектуется на складе',
        'assembling' => 'Комплектуется на складе',
        'shipped' => 'Передан в доставку',
        'in_transit' => 'В пути',
        'delivered' => 'Доставлен',
        'completed' => 'Завершён',
        'cancelled' => 'Отменён',
    ];

    $statusNotes = [
        'pending' => 'Заказ создан и ожидает подтверждения оплаты',
        'awaiting_payment' => 'Заказ создан и ожидает подтверждения оплаты',
        'paid' => 'Оплата подтверждена',
        'processing' => 'Проверка комплектации и упаковки',
        'assembling' => 'Проверка комплектации и упаковки',
        'shipped' => 'Передан в курьерскую службу',
        'in_transit' => 'Курьер в пути по адресу доставки',
        'delivered' => 'Заказ вручён покупателю',
        'completed' => 'Заказ успешно завершён',
        'cancelled' => 'Заказ отменён',
    ];

    $ordNumVal = old('order_number', request('order_number', $order->order_number ?? ''));
    $phoneVal = old('phone', request('phone', ''));
@endphp

<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="rounded-3xl border border-[#E7E5E4] bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold tracking-tight text-[#1C1917] sm:text-3xl">Отслеживание заказа</h1>
        <p class="mt-1.5 text-sm text-[#78716C]">Введите номер заказа и телефон, указанный при оформлении.</p>

        <form method="GET" action="{{ route('orders.track') }}" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-end">
            <div class="sm:col-span-4">
                <label for="order_number" class="mb-1.5 block text-xs font-medium text-[#57534E]">Номер заказа</label>
                <input
                    id="order_number"
                    type="text"
                    name="order_number"
                    value="{{ $ordNumVal }}"
                    placeholder="MB-2026-000123"
                    required
                    class="w-full rounded-xl border border-[#D6D3D1] bg-[#FAF8F5] px-4 py-2.5 text-sm text-[#1C1917] placeholder-[#A8A29E] focus:border-[#8B4513] focus:bg-white focus:outline-none"
                >
            </div>

            <div class="sm:col-span-4">
                <label for="phone" class="mb-1.5 block text-xs font-medium text-[#57534E]">Телефон покупателя</label>
                <input
                    id="phone"
                    type="text"
                    name="phone"
                    value="{{ $phoneVal }}"
                    placeholder="+7 (701) 452-88-19"
                    class="w-full rounded-xl border border-[#D6D3D1] bg-[#FAF8F5] px-4 py-2.5 text-sm text-[#1C1917] placeholder-[#A8A29E] focus:border-[#8B4513] focus:bg-white focus:outline-none"
                >
            </div>

            <div class="sm:col-span-4">
                <button type="submit" class="w-full rounded-xl bg-[#8B4513] px-6 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#72380F]">
                    Проверить статус
                </button>
            </div>
        </form>

        @if(!empty($errorMessage ?? $notFound ?? null) || (request()->filled('order_number') && empty($order)))
            <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errorMessage ?? 'Заказ с таким номером и телефоном не найден. Проверьте правильность данных.' }}
            </div>
        @endif
    </div>

    @if(!empty($order))
        @php
            $displayNumber = $order->order_number ?? $order->number ?? ('MB-' . $order->id);
            $currentStatus = $order->status ?? 'pending';
            $currentStatusLabel = $statusTitles[$currentStatus] ?? $currentStatus;
            $shipment = $order->latestShipment ?? $order->shipments?->first();
            $trackingNumber = $shipment?->tracking_number ?? $order->tracking_number ?? null;

            $rawHistories = collect($histories ?? $order->statusHistories ?? []);
            $steps = [];
            foreach ($rawHistories as $idx => $h) {
                $stCode = $h->to_status ?? $h->new_status ?? $h->status ?? '';
                $title = $statusTitles[$stCode] ?? ($stCode ?: 'Статус обновлён');
                $note = $h->comment ?? $h->note ?? $h->description ?? ($statusNotes[$stCode] ?? '');
                $dt = $h->created_at ? \Carbon\Carbon::parse($h->created_at)->format('d.m.Y, H:i') : '';
                $steps[] = [
                    'title' => $title,
                    'meta' => trim($dt . ($note ? ' • ' . $note : '')),
                    'state' => ($idx === $rawHistories->count() - 1 && !in_array($currentStatus, ['delivered', 'completed', 'cancelled'])) ? 'current' : 'done',
                ];
            }

            if (empty($steps)) {
                $steps[] = [
                    'title' => $currentStatusLabel,
                    'meta' => ($order->created_at ? $order->created_at->format('d.m.Y, H:i') : '') . ' • ' . ($statusNotes[$currentStatus] ?? ''),
                    'state' => in_array($currentStatus, ['delivered', 'completed']) ? 'done' : 'current',
                ];
            }

            if (!in_array($currentStatus, ['delivered', 'completed', 'cancelled'])) {
                $plannedStages = [
                    ['codes' => ['processing', 'assembling', 'shipped', 'in_transit', 'delivered', 'completed'], 'title' => 'Комплектуется на складе', 'meta' => 'Подготовка и упаковка на складе'],
                    ['codes' => ['shipped', 'in_transit', 'delivered', 'completed'], 'title' => 'Передан в доставку', 'meta' => 'Передача в службу доставки'],
                    ['codes' => ['delivered', 'completed'], 'title' => 'Доставлен → Завершён', 'meta' => 'Вручение покупателю'],
                ];
                $existingTitles = array_column($steps, 'title');
                foreach ($plannedStages as $ps) {
                    if (!in_array($currentStatus, $ps['codes'], true) && !in_array($ps['title'], $existingTitles, true)) {
                        $steps[] = [
                            'title' => $ps['title'],
                            'meta' => $ps['meta'],
                            'state' => 'upcoming',
                        ];
                    }
                }
            }

            $cityName = is_object($order->city)
                ? ($order->city->name ?? '')
                : (is_array($order->city) ? ($order->city['name'] ?? '') : (string)($order->city ?? ''));

            $addressParts = array_filter([
                $cityName !== '' ? 'г. ' . $cityName : null,
                $order->street ? 'ул. ' . $order->street : null,
                $order->building ? 'д. ' . $order->building : null,
                $order->apartment ? 'кв. ' . $order->apartment : null,
            ]);
            $fullAddress = !empty($addressParts) ? implode(', ', $addressParts) : ($order->delivery_method === 'pickup' ? 'Самовывоз со склада (г. Алматы)' : 'Уточняется менеджером');

            $servicesList = collect($order->services ?? []);
            $servicesText = $servicesList->isNotEmpty()
                ? $servicesList->map(fn($s) => $s->name ?? $s->service?->name ?? '')->filter()->implode(', ')
                : 'Не выбраны';
        @endphp

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <div class="rounded-3xl border border-[#E7E5E4] bg-white p-6 shadow-sm sm:p-8 lg:col-span-7">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#F5F5F4] pb-5">
                    <div>
                        <p class="text-xs text-[#78716C]">Заказ от {{ $order->created_at?->format('d.m.Y') }}</p>
                        <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#1C1917]">{{ $displayNumber }}</h2>
                    </div>

                    <span class="inline-flex items-center gap-2 rounded-full border border-[#E7D5C5] bg-[#FDF6EE] px-3.5 py-1 text-xs font-semibold text-[#8B4513]">
                        <span class="h-2 w-2 rounded-full bg-[#8B4513]"></span>
                        {{ $currentStatusLabel }}
                    </span>
                </div>

                <div class="mt-6 space-y-0">
                    @foreach($steps as $i => $step)
                        @php
                            $isLast = $i === count($steps) - 1;
                            $dotClass = match($step['state']) {
                                'done' => 'bg-[#15803D] ring-4 ring-[#DCFCE7]',
                                'current' => 'bg-[#8B4513] ring-4 ring-[#FDE8D7]',
                                default => 'bg-[#D6D3D1]',
                            };
                            $titleClass = match($step['state']) {
                                'done' => 'text-[#1C1917]',
                                'current' => 'text-[#8B4513]',
                                default => 'text-[#78716C]',
                            };
                        @endphp
                        <div class="relative flex gap-4 pb-6 {{ $isLast ? 'pb-0' : '' }}">
                            @if(!$isLast)
                                <div class="absolute left-[5px] top-3 h-full w-[2px] {{ $step['state'] === 'done' ? 'bg-[#BBF7D0]' : 'bg-[#E7E5E4]' }}"></div>
                            @endif

                            <div class="relative z-10 mt-1.5 h-3 w-3 shrink-0 rounded-full {{ $dotClass }}"></div>

                            <div>
                                <p class="text-sm font-semibold {{ $titleClass }}">{{ $step['title'] }}</p>
                                @if(!empty($step['meta']))
                                    <p class="mt-0.5 text-xs text-[#78716C]">{{ $step['meta'] }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-6 lg:col-span-5">
                <div class="rounded-3xl border border-[#E7E5E4] bg-white p-6 shadow-sm sm:p-8">
                    <h3 class="text-lg font-bold text-[#1C1917]">Информация о доставке</h3>

                    <dl class="mt-5 divide-y divide-[#F5F5F4] text-sm">
                        <div class="flex items-start justify-between gap-4 py-3">
                            <dt class="shrink-0 text-[#78716C]">Трек-номер</dt>
                            <dd class="text-right font-mono font-semibold text-[#1C1917]">
                                {{ $trackingNumber ?: 'Будет назначен после отправки' }}
                            </dd>
                        </div>

                        <div class="flex items-start justify-between gap-4 py-3">
                            <dt class="shrink-0 text-[#78716C]">Ожидаемая доставка</dt>
                            <dd class="text-right font-medium text-[#1C1917]">
                                {{ $shipment?->estimated_delivery_at ? \Carbon\Carbon::parse($shipment->estimated_delivery_at)->format('d.m.Y, 14:00–18:00') : ($order->created_at ? $order->created_at->copy()->addDays(3)->format('d.m.Y, 14:00–18:00') : '—') }}
                            </dd>
                        </div>

                        <div class="flex items-start justify-between gap-4 py-3">
                            <dt class="shrink-0 text-[#78716C]">Адрес</dt>
                            <dd class="break-words text-right font-medium text-[#1C1917]">{{ $fullAddress }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4 py-3">
                            <dt class="shrink-0 text-[#78716C]">Доп. услуги</dt>
                            <dd class="text-right font-medium text-[#1C1917]">{{ $servicesText }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4 pt-3">
                            <dt class="shrink-0 text-[#78716C]">Сумма заказа</dt>
                            <dd class="text-right text-base font-bold text-[#1C1917]">
                                {{ number_format((float)($order->total_amount ?? $order->total ?? 0), 0, '.', ' ') }} ₸
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection