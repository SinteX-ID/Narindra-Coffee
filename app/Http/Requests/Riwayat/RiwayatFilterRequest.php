<?php

namespace App\Http\Requests\Riwayat;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiwayatFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'cashier' => ['nullable', 'integer', 'exists:users,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'start.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'end.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'end.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'status.enum' => 'Status tidak dikenal.',
            'method.enum' => 'Metode tidak dikenal.',
            'cashier.exists' => 'Kasir tidak ditemukan.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
        ];
    }

    /**
     * @return array{start: string|null, end: string|null, status: string|null, method: string|null, cashier: string|null, q: string|null}
     */
    public function filters(): array
    {
        return [
            'start' => $this->input('start') ?: null,
            'end' => $this->input('end') ?: null,
            'status' => $this->input('status') ?: null,
            'method' => $this->input('method') ?: null,
            'cashier' => $this->input('cashier') ?: null,
            'q' => $this->input('q') ? trim((string) $this->input('q')) ?: null : null,
        ];
    }
}
