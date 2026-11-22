<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\ShiftStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SettingSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
        ]);

        DB::transaction(function (): void {
            $this->removePreviousDemoData();

            /** @var User $kasir */
            $kasir = User::query()->where('username', 'kasir1')->firstOrFail();
            $products = Product::query()->pluck('id', 'code')->all();

            foreach ($this->days() as $day) {
                $this->seedDay($day, $kasir, $products);
            }
        });

        $this->command?->info('Data demo dua hari berhasil dibuat. Gunakan hanya untuk lokal/UAT, bukan produksi.');
    }

    private function removePreviousDemoData(): void
    {
        $shiftIds = Shift::query()
            ->where('closing_token', 'like', 'demo-close-%')
            ->pluck('id')
            ->all();

        Order::query()
            ->where('client_token', 'like', 'demo-%')
            ->when($shiftIds !== [], fn (Builder $query): Builder => $query->orWhereIn('shift_id', $shiftIds))
            ->delete();

        Shift::query()->whereIn('id', $shiftIds)->delete();
    }

    /**
     * @param  array<string, mixed>  $day
     * @param  array<string, int>  $products
     */
    private function seedDay(array $day, User $kasir, array $products): void
    {
        $date = (string) $day['date'];
        $openedAt = Carbon::parse($date.' 07:00:00');
        $closedAt = Carbon::parse($date.' 15:00:00');

        if ($closedAt->isFuture()) {
            $closedAt = now()->copy()->subMinutes(5);
            $openedAt = $closedAt->copy()->subHours(2);
        }

        $totals = ['tunai' => 0, 'qris' => 0, 'transfer' => 0];

        foreach ($day['orders'] as $order) {
            if ($order['method'] !== null && $order['status'] !== 'dibatalkan') {
                $totals[(string) $order['method']] += $this->orderTotal($order, $products);
            }
        }

        $expectedCash = (int) $day['opening_cash'] + $totals['tunai'];
        $countedCash = (int) $day['counted_cash'];

        /** @var Shift $shift */
        $shift = Shift::query()->create([
            'cashier_id' => $kasir->id,
            'business_date' => $date,
            'opened_at' => $openedAt,
            'opening_cash' => $day['opening_cash'],
            'closed_at' => $closedAt,
            'status' => ShiftStatus::Closed,
            'closing_token' => 'demo-close-'.$date,
            'cash_sales' => $totals['tunai'],
            'qris_total' => $totals['qris'],
            'transfer_total' => $totals['transfer'],
            'expected_cash' => $expectedCash,
            'counted_cash' => $countedCash,
            'variance' => $countedCash - $expectedCash,
            'variance_note' => $day['variance_note'],
        ]);

        foreach ($day['orders'] as $index => $order) {
            $this->seedOrder($shift, $kasir, $products, $date, $order, $openedAt, $index);
        }
    }

    /**
     * @param  array<string, mixed>  $order
     * @param  array<string, int>  $products
     */
    private function seedOrder(
        Shift $shift,
        User $kasir,
        array $products,
        string $date,
        array $order,
        Carbon $openedAt,
        int $index,
    ): void {
        $total = $this->orderTotal($order, $products);
        $status = (string) $order['status'];
        $paidAt = $openedAt->copy()->addMinutes(5 + $index * 6);
        $queuedAt = $paidAt->copy()->addMinute();
        $startedAt = in_array($status, ['proses', 'selesai'], true)
            ? $queuedAt->copy()->addMinutes(4)
            : null;
        $doneAt = $status === 'selesai'
            ? $startedAt?->copy()->addMinutes(9)
            : null;

        /** @var Order $created */
        $created = Order::query()->create([
            'shift_id' => $shift->id,
            'business_date' => $date,
            'order_no' => $order['no'],
            'order_type' => OrderType::from((string) $order['type']),
            'table_label' => $order['table'] ?? null,
            'customer_name' => $order['customer'] ?? null,
            'note' => $order['note'] ?? null,
            'status' => $status,
            'subtotal' => $total,
            'total' => $total,
            'created_by' => $kasir->id,
            'paid_at' => $status === 'dibatalkan' ? null : $paidAt,
            'queued_at' => $status === 'dibatalkan' ? null : $queuedAt,
            'started_at' => $startedAt,
            'done_at' => $doneAt,
            'cancelled_at' => $status === 'dibatalkan' ? $paidAt : null,
            'cancelled_by' => $status === 'dibatalkan' ? $kasir->id : null,
            'cancel_reason' => $status === 'dibatalkan' ? 'Pelanggan membatalkan pesanan.' : null,
            'client_token' => 'demo-'.$date.'-'.$order['no'],
        ]);

        foreach ($order['items'] as $code => $quantity) {
            /** @var Product $product */
            $product = Product::query()->findOrFail($products[(string) $code]);

            $created->items()->create([
                'product_id' => $product->id,
                'name_snapshot' => $product->name,
                'price_snapshot' => (int) $product->price,
                'quantity' => $quantity,
                'note' => $order['item_notes'][(string) $code] ?? null,
                'line_total' => (int) $product->price * $quantity,
            ]);
        }

        if ($status === 'dibatalkan' || $order['method'] === null) {
            return;
        }

        $method = PaymentMethod::from((string) $order['method']);
        $tendered = $method === PaymentMethod::Tunai
            ? (int) ($order['tendered'] ?? $total)
            : $total;

        Payment::query()->create([
            'order_id' => $created->id,
            'method' => $method,
            'amount_due' => $total,
            'amount_tendered' => $tendered,
            'change_amount' => $tendered - $total,
            'reference' => $method === PaymentMethod::Tunai
                ? null
                : strtoupper($method->value).'-DEMO-'.$date.'-'.$order['no'],
            'received_by' => $kasir->id,
            'paid_at' => $paidAt,
        ]);
    }

    /**
     * @param  array<string, mixed>  $order
     * @param  array<string, int>  $products
     */
    private function orderTotal(array $order, array $products): int
    {
        $total = 0;

        foreach ($order['items'] as $code => $quantity) {
            /** @var Product $product */
            $product = Product::query()->findOrFail($products[(string) $code]);
            $total += (int) $product->price * $quantity;
        }

        return $total;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function days(): array
    {
        return [
            [
                'date' => now()->toDateString(),
                'opening_cash' => 150000,
                'counted_cash' => 247000,
                'variance_note' => null,
                'orders' => [
                    [
                        'no' => 'D001', 'type' => 'dine_in', 'table' => 'Meja 1',
                        'items' => ['KOP-001' => 2, 'MAK-003' => 1],
                        'item_notes' => ['KOP-001' => 'Kurang manis'],
                        'method' => 'tunai', 'tendered' => 50000, 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D002', 'type' => 'takeaway', 'customer' => 'Bu Sari',
                        'items' => ['KOP-002' => 1, 'DES-001' => 1],
                        'method' => 'qris', 'status' => 'antre',
                    ],
                    [
                        'no' => 'D003', 'type' => 'dine_in', 'table' => 'Meja 5',
                        'items' => ['KOP-003' => 1, 'KOP-005' => 1],
                        'method' => 'transfer', 'status' => 'proses',
                    ],
                    [
                        'no' => 'D004', 'type' => 'dine_in', 'table' => 'Meja 2',
                        'items' => ['MAK-001' => 1, 'KOP-004' => 1],
                        'method' => 'tunai', 'tendered' => 30000, 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D005', 'type' => 'takeaway', 'customer' => 'Pak Budi',
                        'items' => ['MAK-002' => 2, 'KOP-001' => 1],
                        'method' => 'qris', 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D006', 'type' => 'dine_in', 'table' => 'Meja 4',
                        'items' => ['DES-001' => 1, 'KOP-002' => 1],
                        'method' => 'tunai', 'tendered' => 50000, 'status' => 'selesai',
                        'note' => 'Tambah sedotan.',
                    ],
                    [
                        'no' => 'D007', 'type' => 'takeaway', 'customer' => 'Ibu Rina',
                        'items' => ['KOP-005' => 2],
                        'method' => 'transfer', 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D008', 'type' => 'dine_in', 'table' => 'Meja 6',
                        'items' => ['MAK-003' => 1],
                        'method' => null, 'status' => 'dibatalkan',
                    ],
                ],
            ],
            [
                'date' => now()->subDay()->toDateString(),
                'opening_cash' => 150000,
                'counted_cash' => 233000,
                'variance_note' => 'Kembalian kurang satu lembar saat serah terima.',
                'orders' => [
                    [
                        'no' => 'D001', 'type' => 'dine_in', 'table' => 'Meja 1',
                        'items' => ['KOP-001' => 1, 'MAK-001' => 1],
                        'method' => 'tunai', 'tendered' => 30000, 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D002', 'type' => 'takeaway', 'customer' => 'Dinda',
                        'items' => ['KOP-002' => 2],
                        'method' => 'qris', 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D003', 'type' => 'dine_in', 'table' => 'Meja 3',
                        'items' => ['KOP-003' => 1, 'DES-001' => 1],
                        'method' => 'transfer', 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D004', 'type' => 'dine_in', 'table' => 'Meja 7',
                        'items' => ['MAK-002' => 1, 'KOP-004' => 1],
                        'method' => 'tunai', 'tendered' => 50000, 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D005', 'type' => 'takeaway', 'customer' => 'Bu Ani',
                        'items' => ['KOP-005' => 1, 'MAK-003' => 2],
                        'method' => 'qris', 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D006', 'type' => 'dine_in', 'table' => 'Meja 8',
                        'items' => ['KOP-001' => 1, 'KOP-002' => 1],
                        'method' => 'tunai', 'tendered' => 25000, 'status' => 'selesai',
                    ],
                    [
                        'no' => 'D007', 'type' => 'takeaway', 'customer' => 'Rizky',
                        'items' => ['DES-001' => 2],
                        'method' => null, 'status' => 'dibatalkan',
                    ],
                ],
            ],
        ];
    }
}
