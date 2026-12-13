<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function track(Request $request): View
    {
        $orderNumber = trim((string) $request->query('order_number', ''));
        $phone = trim((string) $request->query('phone', ''));
        $email = trim((string) $request->query('email', ''));

        $order = null;
        $searched = $orderNumber !== '';
        $error = null;

        if ($searched) {
            $candidate = Order::query()
                ->where('order_number', $orderNumber)
                ->with(['items', 'statusHistory', 'shipments.events'])
                ->first();

            if (! $candidate) {
                $error = 'Заказ с таким номером не найден.';
            } elseif ($phone === '' && $email === '') {
                $error = 'Укажите телефон или email, указанный при оформлении заказа.';
            } else {
                $phoneMatches = $phone !== '' && $this->normalizePhone($candidate->customer_phone) === $this->normalizePhone($phone);
                $emailMatches = $email !== '' && mb_strtolower((string) $candidate->customer_email) === mb_strtolower($email);

                if ($phoneMatches || $emailMatches) {
                    $order = $candidate;
                } else {
                    $error = 'Контактные данные не совпадают с данными заказа.';
                }
            }
        }

        return view('orders.track', compact('order', 'searched', 'error', 'orderNumber', 'phone', 'email'));
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) > 10) {
            return substr($digits, -10);
        }

        return $digits;
    }
}
