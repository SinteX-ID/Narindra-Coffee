<?php

namespace App\Http\Requests\Owner;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(['today', 'yesterday', '7d', 'this_month', 'last_month', 'custom'])],
            'start' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'end' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'period.in' => 'Periode tidak dikenal.',
            'start.required_if' => 'Tanggal awal wajib diisi untuk rentang kustom.',
            'end.required_if' => 'Tanggal akhir wajib diisi untuk rentang kustom.',
            'start.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'end.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'end.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'method.enum' => 'Metode pembayaran tidak dikenal.',
            'status.enum' => 'Status order tidak dikenal.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('period') !== 'custom' || ! $this->input('start') || ! $this->input('end')) {
                return;
            }

            $start = Carbon::parse((string) $this->input('start'))->startOfDay();
            $end = Carbon::parse((string) $this->input('end'))->startOfDay();

            if ($start->diffInDays($end) > 366) {
                $validator->errors()->add('end', 'Rentang kustom maksimal 366 hari.');
            }
        });
    }

    public function period(): string
    {
        return (string) ($this->input('period') ?: 'today');
    }

    public function method(): ?string
    {
        $value = $this->input('method');

        return $value === null || $value === '' ? null : (string) $value;
    }

    public function status(): ?string
    {
        $value = $this->input('status');

        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * @return array{period: string, start: string|null, end: string|null, method: string|null, status: string|null}
     */
    public function filters(): array
    {
        return [
            'period' => $this->period(),
            'start' => $this->input('start'),
            'end' => $this->input('end'),
            'method' => $this->method(),
            'status' => $this->status(),
        ];
    }
}
