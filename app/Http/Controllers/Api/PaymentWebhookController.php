<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function callback(Request $request, PaymentGatewayInterface $paymentGateway): JsonResponse
    {
        $validated = $request->validate([
            'transaction_id' => ['required_without:payment_id', 'nullable', 'string', 'max:128'],
            'payment_id' => ['required_without:transaction_id', 'nullable', 'integer'],
            'status' => ['required', 'string', 'max:32'],
            'error_message' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $paymentGateway->handleWebhook($validated);
        $httpCode = (int) ($result['http_code'] ?? (($result['success'] ?? false) ? 200 : 422));

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'status' => $result['status'] ?? null,
            'message' => $result['message'] ?? null,
        ], $httpCode);
    }
}
