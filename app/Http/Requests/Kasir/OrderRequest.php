<?php

namespace App\Http\Requests\Kasir;

use App\Enums\OrderType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $cart = json_decode((string) $this->input('cart', ''), true);

        $items = is_array($cart)
            ? array_values(array_map(
                fn (mixed $item): array => [
                    // Frontend menyimpan keranjang dengan kunci camelCase.
                    'product_id' => is_array($item) ? ($item['product_id'] ?? $item['productId'] ?? null) : null,
                    'qty' => is_array($item) ? ($item['qty'] ?? null) : null,
                    'note' => is_array($item) ? ($item['note'] ?? null) : null,
                ],
                $cart,
            ))
            : [];

        $this->merge(['cart_items' => $items]);
    }

    public function rules(): array
    {
        return [
            'client_token' => ['required', 'uuid'],
            'order_type' => ['required', Rule::enum(OrderType::class)],
            'table_label' => ['required_if:order_type,dine_in', 'nullable', 'string', 'max:40'],
            'customer_name' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
            'cart_items' => ['required', 'array', 'min:1', 'max:50'],
            'cart_items.*.product_id' => ['required', 'integer', 'min:1'],
            'cart_items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'cart_items.*.note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'cart_items.required' => 'Keranjang masih kosong.',
            'cart_items.min' => 'Keranjang masih kosong.',
            'cart_items.*.product_id.required' => 'Produk pada keranjang tidak valid.',
            'cart_items.*.qty.min' => 'Jumlah tiap item minimal 1.',
            'table_label.required_if' => 'Nomor atau nama meja wajib diisi untuk Dine-in.',
        ];
    }

    /**
     * Hanya product_id, qty, dan note yang dipercaya dari browser.
     * Harga selalu dihitung ulang di server.
     *
     * @return array<int, array{product_id: int, qty: int, note: string|null}>
     */
    public function items(): array
    {
        return collect($this->input('cart_items', []))
            ->map(fn (array $item): array => [
                'product_id' => (int) $item['product_id'],
                'qty' => (int) $item['qty'],
                'note' => isset($item['note']) ? trim((string) $item['note']) : null,
            ])
            ->all();
    }
}
