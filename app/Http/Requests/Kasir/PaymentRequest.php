<?php

namespace App\Http\Requests\Kasir;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $tendered = $this->input('amount_tendered');

        if (is_string($tendered)) {
            $digits = preg_replace('/\D/', '', $tendered);
            $this->merge([
                'amount_tendered' => $digits === '' ? null : (int) $digits,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount_tendered' => ['required_if:method,tunai', 'nullable', 'integer', 'min:0', 'max:2147483647'],
            'reference' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'amount_tendered.required_if' => 'Uang diterima wajib diisi untuk pembayaran tunai.',
            'amount_tendered.integer' => 'Uang diterima harus berupa angka.',
            'amount_tendered.min' => 'Uang diterima tidak boleh negatif.',
            'reference.max' => 'Nomor referensi maksimal 80 karakter.',
        ];
    }

    public function method(): PaymentMethod
    {
        $method = $this->enum('method', PaymentMethod::class);

        return $method ?? PaymentMethod::from((string) $this->input('method'));
    }

    public function amountTendered(): int
    {
        return (int) $this->input('amount_tendered', 0);
    }
}
