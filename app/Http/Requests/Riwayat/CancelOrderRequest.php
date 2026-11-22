<?php

namespace App\Http\Requests\Riwayat;

use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'confirm' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
            'reason.min' => 'Alasan pembatalan minimal 5 karakter.',
            'reason.max' => 'Alasan pembatalan maksimal 255 karakter.',
            'confirm.required' => 'Centang konfirmasi sebelum membatalkan.',
            'confirm.accepted' => 'Centang konfirmasi sebelum membatalkan.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->input('reason'));
    }
}
