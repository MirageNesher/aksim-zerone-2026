<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class FakePayProcessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'card_number' => ['required_without:code', 'nullable', 'string', 'max:32'],
            'expiry' => ['nullable', 'string', 'max:10'],
            'cvv' => ['nullable', 'string', 'max:4'],
            'code' => ['nullable', 'string', 'max:10'],
        ];
    }
}
