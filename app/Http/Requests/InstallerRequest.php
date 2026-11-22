<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InstallerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'connection' => ['required', 'in:mysql,sqlite'],
            'host' => ['required_if:connection,mysql', 'nullable', 'string', 'max:255'],
            'port' => ['required_if:connection,mysql', 'nullable', 'integer', 'min:1', 'max:65535'],
            'database' => ['required', 'string', 'max:255'],
            'username' => ['required_if:connection,mysql', 'nullable', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'max:255'],
            'app_url' => ['nullable', 'url', 'max:255'],

            'store_name' => ['required', 'string', 'max:80'],
            'store_address' => ['nullable', 'string', 'max:200'],
            'store_phone' => ['nullable', 'string', 'max:40'],
            'logo' => ['nullable', 'image', 'extensions:jpg,jpeg,png,webp', 'max:2048'],

            'admin_name' => ['required', 'string', 'max:80'],
            'admin_username' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_.-]+$/i'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],

            'sample_menu' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi.',
            'min' => ':attribute terlalu pendek.',
            'max' => ':attribute terlalu panjang.',
            'image' => ':attribute harus berupa gambar.',
            'extensions' => 'Ekstensi :attribute tidak didukung.',
            'confirmed' => 'Konfirmasi password tidak cocok.',
            'regex' => ':attribute hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.',
            'url' => ':attribute harus berupa URL.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'database' => 'Nama database',
            'username' => 'Username database',
            'password' => 'Password database',
            'admin_username' => 'Username admin',
            'admin_password' => 'Password admin',
            'store_name' => 'Nama toko',
            'logo' => 'Logo',
        ];
    }
}
