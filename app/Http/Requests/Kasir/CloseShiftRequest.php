<?php

namespace App\Http\Requests\Kasir;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CloseShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_token' => ['required', 'uuid'],
            'denominations' => ['required', 'array', 'min:1'],
            'denominations.*.denomination' => ['required', 'integer', 'min:1'],
            'denominations.*.quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variance_note' => ['nullable', 'string', 'max:500'],
            'confirm_in_progress' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'client_token.required' => 'Token penutupan wajib diisi.',
            'denominations.required' => 'Hitungan pecahan wajib diisi.',
            'denominations.min' => 'Hitungan pecahan wajib diisi.',
            'denominations.*.quantity.min' => 'Jumlah pecahan tidak boleh negatif.',
            'variance_note.max' => 'Catatan selisih maksimal 500 karakter.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowed = collect(json_decode((string) setting('denominations', '[]'), true) ?: [])
                ->map(fn ($value): int => (int) $value)
                ->filter(fn (int $value): bool => $value > 0)
                ->unique()
                ->sortByDesc(fn (int $value): int => $value)
                ->values()
                ->all();

            $submitted = collect($this->input('denominations', []))
                ->pluck('denomination')
                ->map(fn ($value): int => (int) $value)
                ->filter()
                ->unique()
                ->sortByDesc(fn (int $value): int => $value)
                ->values()
                ->all();

            if ($allowed !== [] && $submitted !== $allowed) {
                $validator->errors()->add('denominations', 'Pecahan uang tidak sesuai pengaturan toko.');
            }
        });
    }

    public function clientToken(): string
    {
        return (string) $this->input('client_token');
    }

    /**
     * @return array<int, array{denomination: int, quantity: int}>
     */
    public function rows(): array
    {
        return collect($this->input('denominations', []))
            ->map(fn (array $row): array => [
                'denomination' => (int) $row['denomination'],
                'quantity' => (int) $row['quantity'],
            ])
            ->values()
            ->all();
    }

    public function varianceNote(): ?string
    {
        $note = $this->input('variance_note');

        return $note === null ? null : (string) $note;
    }

    public function confirmInProgress(): bool
    {
        return $this->boolean('confirm_in_progress');
    }
}
