<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderInvoiceController extends Controller
{
    public function show(Request $request, int $order): View
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPanel(Filament::getPanel('admin')), 403);

        $orderModel = Order::withTrashed()
            ->with(['items', 'city', 'district', 'latestShipment', 'payments'])
            ->findOrFail($order);

        $settings = Setting::whereIn('key', [
            'store_name',
            'store_phone',
            'store_email',
            'company_legal_name',
            'company_bin',
            'company_address',
        ])->pluck('value', 'key');

        return view('admin.orders.invoice', [
            'order' => $orderModel,
            'settings' => $settings,
        ]);
    }
}
