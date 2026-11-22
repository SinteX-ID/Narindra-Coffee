<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:120'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'paper_width' => ['required', 'in:58,80'],
            'auto_print_receipt' => ['nullable', 'boolean'],
            'denominations' => ['required', 'string', 'max:500'],
            'late_threshold_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'poll_interval_seconds' => ['required', 'integer', 'min:1', 'max:60'],
        ];
    }

    public function denominations(): array
    {
        $values = [];

        foreach (explode(',', (string) $this->input('denominations')) as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            if (! ctype_digit($part) || (int) $part <= 0) {
                continue;
            }

            $values[] = (int) $part;
        }

        return array_values(array_unique($values));
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $values = $this->denominations();

            if ($values === []) {
                $validator->errors()->add('denominations', 'Isi minimal satu pecahan uang yang valid.');

                return;
            }

            if (count($values) > 20) {
                $validator->errors()->add('denominations', 'Maksimal 20 pecahan uang.');
            }
        });
    }
}
