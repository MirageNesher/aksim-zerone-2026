<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'delivery_method' => ['required', 'in:courier,pickup'],
            'payment_method' => ['required', 'in:online,cash_on_delivery'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'street' => ['required_if:delivery_method,courier', 'nullable', 'string', 'max:255'],
            'building' => ['required_if:delivery_method,courier', 'nullable', 'string', 'max:64'],
            'apartment' => ['nullable', 'string', 'max:64'],
            'floor' => ['nullable', 'string', 'max:32'],
            'has_elevator' => ['nullable', 'boolean'],
            'delivery_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
