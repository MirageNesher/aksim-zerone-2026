<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Накладная {{ $order->order_number }} — {{ $settings['store_name'] ?? 'MebelShop' }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #111827;
            margin: 0;
            padding: 24px;
            background: #f9fafb;
            font-size: 13px;
            line-height: 1.45;
        }
        .sheet {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            padding: 32px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }
        .toolbar {
            max-width: 860px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-block;
            padding: 9px 16px;
            background: #d97706;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-secondary {
            background: #e5e7eb;
            color: #111827;
        }
        .header {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            border-bottom: 2px solid #111827;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 6px; font-size: 20px; }
        .muted { color: #6b7280; }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }
        .box {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px 14px;
        }
        .box h3 {
            margin: 0 0 8px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
        }
        .right { text-align: right; }
        .totals {
            margin-left: auto;
            width: 340px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
        }
        .totals-row.grand {
            border-top: 2px solid #111827;
            margin-top: 6px;
            padding-top: 8px;
            font-size: 16px;
            font-weight: 700;
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            margin-top: 36px;
            padding-top: 16px;
        }
        .sign-line {
            border-bottom: 1px solid #111827;
            height: 28px;
            margin-bottom: 4px;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: none; padding: 0; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ url('/admin/orders/' . $order->id) }}" class="btn btn-secondary">← Назад к заказу</a>
        <button type="button" onclick="window.print()" class="btn">Распечатать накладную</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1>Товарная накладная № {{ $order->order_number }}</h1>
                <div class="muted">
                    Дата оформления: {{ $order->created_at?->format('d.m.Y H:i') }} ·
                    Статус: {{ \App\Filament\Support\AdminFormats::orderStatusLabel($order->status) }}
                </div>
            </div>
            <div style="text-align: right;">
                <strong>{{ $settings['company_legal_name'] ?? $settings['store_name'] ?? 'MebelShop' }}</strong><br>
                @if (! empty($settings['company_bin']))
                    <span class="muted">БИН/ИИН: {{ $settings['company_bin'] }}</span><br>
                @endif
                <span class="muted">{{ $settings['company_address'] ?? '' }}</span><br>
                <span class="muted">{{ $settings['store_phone'] ?? '' }}</span>
            </div>
        </div>

        <div class="grid">
            <div class="box">
                <h3>Получатель</h3>
                <strong>{{ $order->customer_name }}</strong><br>
                Тел.: {{ $order->customer_phone }}<br>
                @if ($order->customer_email)
                    Email: {{ $order->customer_email }}<br>
                @endif
                Способ оплаты: {{ $order->payment_method === 'online' ? 'Онлайн-оплата' : 'При получении' }}
                ({{ \App\Filament\Support\AdminFormats::paymentStatusLabel($order->payment_status) }})
            </div>
            <div class="box">
                <h3>Доставка</h3>
                Способ: {{ $order->delivery_method === 'pickup' ? 'Самовывоз' : 'Курьерская доставка' }}<br>
                Адрес:
                {{ collect([$order->city_name, $order->district_name, $order->street, $order->building ? 'д. ' . $order->building : null, $order->apartment ? 'кв. ' . $order->apartment : null])->filter()->implode(', ') ?: 'Самовывоз со склада' }}
                @if ($order->floor)
                    <br>Этаж: {{ $order->floor }} ({{ $order->has_elevator ? 'лифт есть' : 'без лифта' }})
                @endif
                @if ($order->latestShipment?->tracking_number)
                    <br>Трек-номер: <strong>{{ $order->latestShipment->tracking_number }}</strong>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 36px;">№</th>
                    <th>Наименование товара / варианта</th>
                    <th style="width: 120px;">SKU</th>
                    <th class="right" style="width: 110px;">Цена</th>
                    <th class="right" style="width: 65px;">Кол-во</th>
                    <th class="right" style="width: 110px;">Услуги</th>
                    <th class="right" style="width: 120px;">Сумма</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            @if ($item->variant_name)
                                <div class="muted">{{ $item->variant_name }}</div>
                            @endif
                            @if (! empty($item->services_snapshot))
                                <div class="muted">
                                    Услуги: {{ collect($item->services_snapshot)->pluck('name')->implode(', ') }}
                                </div>
                            @endif
                        </td>
                        <td>{{ $item->sku }}</td>
                        <td class="right">{{ \App\Filament\Support\AdminFormats::money($item->price) }}</td>
                        <td class="right">{{ $item->quantity }}</td>
                        <td class="right">{{ \App\Filament\Support\AdminFormats::money($item->services_total) }}</td>
                        <td class="right"><strong>{{ \App\Filament\Support\AdminFormats::money($item->total) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row">
                <span class="muted">Товары:</span>
                <span>{{ \App\Filament\Support\AdminFormats::money($order->subtotal) }}</span>
            </div>
            @if ((float) $order->services_cost > 0)
                <div class="totals-row">
                    <span class="muted">Дополнительные услуги:</span>
                    <span>{{ \App\Filament\Support\AdminFormats::money($order->services_cost) }}</span>
                </div>
            @endif
            @if ((float) $order->discount_amount > 0)
                <div class="totals-row">
                    <span class="muted">Скидка {{ $order->promo_code_snapshot ? "({$order->promo_code_snapshot})" : '' }}:</span>
                    <span>−{{ \App\Filament\Support\AdminFormats::money($order->discount_amount) }}</span>
                </div>
            @endif
            <div class="totals-row">
                <span class="muted">Доставка:</span>
                <span>{{ \App\Filament\Support\AdminFormats::money($order->delivery_cost) }}</span>
            </div>
            <div class="totals-row grand">
                <span>Итого к оплате:</span>
                <span>{{ \App\Filament\Support\AdminFormats::money($order->total) }}</span>
            </div>
        </div>

        @if ($order->delivery_comment || $order->notes)
            <div class="box" style="margin-top: 20px;">
                <h3>Комментарий</h3>
                {{ $order->delivery_comment ?? $order->notes }}
            </div>
        @endif

        <div class="signatures">
            <div>
                <div class="sign-line"></div>
                <div class="muted">Отпустил (склад / менеджер)</div>
            </div>
            <div>
                <div class="sign-line"></div>
                <div class="muted">Получил (подпись покупателя)</div>
            </div>
        </div>
    </div>
</body>
</html>
