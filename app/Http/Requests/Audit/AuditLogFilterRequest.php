<?php

namespace App\Http\Requests\Audit;

use App\Enums\AuditAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuditLogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['nullable', Rule::enum(AuditAction::class)],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.enum' => 'Aksi tidak dikenal.',
            'user_id.exists' => 'Pengguna tidak ditemukan.',
            'start.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'end.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'end.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }

    /**
     * @return array{action: string|null, user_id: string|null, start: string|null, end: string|null}
     */
    public function filters(): array
    {
        return [
            'action' => $this->input('action') ?: null,
            'user_id' => $this->input('user_id') ?: null,
            'start' => $this->input('start') ?: null,
            'end' => $this->input('end') ?: null,
        ];
    }
}
