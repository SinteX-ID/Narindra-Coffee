<?php

namespace App\Http\Requests\Kasir;

use Illuminate\Foundation\Http\FormRequest;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $openingCash = $this->input('opening_cash');

        if (is_string($openingCash)) {
            $digits = preg_replace('/\D/', '', $openingCash);
            $this->merge([
                'opening_cash' => $digits === '' ? null : (int) $digits,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'opening_cash' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'opening_cash.required' => 'Modal awal wajib diisi.',
            'opening_cash.integer' => 'Modal awal harus berupa angka.',
            'opening_cash.min' => 'Modal awal tidak boleh negatif.',
        ];
    }
}
