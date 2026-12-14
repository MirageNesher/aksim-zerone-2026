<?php

use App\Http\Controllers\Api\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/callback', [PaymentWebhookController::class, 'callback'])
    ->name('api.payments.callback');
