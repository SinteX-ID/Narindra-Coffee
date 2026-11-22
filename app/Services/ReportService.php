<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Shift;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReportService
{
    private const CACHE_MINUTES = 5;

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function report(array $filters, int $page = 1): array
    {
        $period = $this->period($filters);

        $data = $this->remember($period, fn (): array => [
            'summary' => $this->summary($period),
            'methods' => $this->methods($period),
            'chart' => $this->chart($period),
            'products' => $this->products($period),
            'categories' => $this->categories($period),
            'shifts' => $this->shifts($period),
        ]);

        return array_merge($data, [
            'period' => $period,
            'filters' => $filters,
            'transactions' => $this->transactions($period, $filters, $page),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function period(array $filters): array
    {
        $today = now()->startOfDay();
        $key = (string) ($filters['period'] ?? 'today');

        [$start, $end, $label] = match ($key) {
            'yesterday' => [
                $today->copy()->subDay(),
                $today->copy()->subDay(),
                'Kemarin',
            ],
            '7d' => [
                $today->copy()->subDays(6),
                $today->copy(),
                '7 hari terakhir',
            ],
            'this_month' => [
                $today->copy()->startOfMonth(),
                $today->copy()->endOfMonth(),
                'Bulan ini',
            ],
            'last_month' => [
                $today->copy()->subMonthNoOverflow()->startOfMonth(),
                $today->copy()->subMonthNoOverflow()->endOfMonth(),
                'Bulan lalu',
            ],
            'custom' => [
                Carbon::parse((string) ($filters['start'] ?? $today->toDateString()))->startOfDay(),
                Carbon::parse((string) ($filters['end'] ?? $today->toDateString()))->startOfDay(),
                'Rentang kustom',
            ],
            default => [
                $today->copy(),
                $today->copy(),
                'Hari ini',
            ],
        };

        if ($key === 'custom' && $start->isSameDay($end)) {
            $label = tanggal_id($start);
        } elseif ($key === 'custom') {
            $label = tanggal_id($start).' – '.tanggal_id($end);
        }

        return [
            'key' => $key,
            'label' => $label,
            'start' => $start,
            'end' => $end,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'is_single_day' => $start->isSameDay($end),
            'is_past' => $end->lt($today),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<int, mixed>>
     */
    public function csvRows(array $filters): array
    {
        $period = $this->period($filters);

        return Order::query()
            ->with([
                'payment:id,order_id,method',
                'createdBy:id,name',
                'items:id,order_id,name_snapshot',
            ])
            ->whereBetween('business_date', [$period['start_date'], $period['end_date']])
            ->when($filters['method'] ?? null, fn ($query, string $method) => $query
                ->whereHas('payment', fn ($paymentQuery) => $paymentQuery->where('method', $method)))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('business_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Order $order): array => [
                $order->business_date->toDateString(),
                $order->order_no ?? '-',
                $order->status->label(),
                $order->payment?->method->label() ?? '-',
                $order->createdBy?->name ?? '-',
                $order->table_label ? 'Meja '.$order->table_label : ($order->customer_name ?? '-'),
                $order->items->pluck('name_snapshot')->implode(', '),
                (int) $order->subtotal,
                (int) $order->total,
                (string) ($order->note ?? ''),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function csv(array $filters): string
    {
        $header = [
            'Tanggal', 'No Order', 'Status', 'Metode', 'Kasir',
            'Meja/Pelanggan', 'Item', 'Subtotal', 'Total', 'Catatan',
        ];

        $lines = [implode(';', array_map(fn (string $cell): string => $this->csvText($cell), $header))];

        foreach ($this->csvRows($filters) as $index => $row) {
            $cells = [];

            foreach ($row as $column => $value) {
                $cells[] = in_array($column, [7, 8], true)
                    ? (string) $value
                    : $this->csvText($value);
            }

            $lines[] = implode(';', $cells);
        }

        return "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
    }

    public function orderDetail(int $id): Order
    {
        return Order::query()
            ->with([
                'items',
                'payment',
                'createdBy:id,name',
                'shift:id,business_date,cashier_id',
                'shift.cashier:id,name',
            ])
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<string, int>
     */
    private function summary(array $period): array
    {
        $paid = $this->paidStatuses();
        $cancelled = OrderStatus::Dibatalkan->value;

        $row = DB::table('orders')
            ->whereBetween('business_date', [$period['start_date'], $period['end_date']])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN total ELSE 0 END), 0) as revenue,
                 COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END), 0) as transactions,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as cancelled_count,
                 COALESCE(SUM(CASE WHEN status = ? THEN total ELSE 0 END), 0) as cancelled_value',
                [...$paid, ...$paid, $cancelled, $cancelled],
            )
            ->first();

        $revenue = (int) ($row->revenue ?? 0);
        $transactions = (int) ($row->transactions ?? 0);

        return [
            'revenue' => $revenue,
            'transactions' => $transactions,
            'average' => $transactions > 0 ? (int) round($revenue / $transactions) : 0,
            'cancelled_count' => (int) ($row->cancelled_count ?? 0),
            'cancelled_value' => (int) ($row->cancelled_value ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<int, array<string, mixed>>
     */
    private function methods(array $period): array
    {
        $rows = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereBetween('orders.business_date', [$period['start_date'], $period['end_date']])
            ->whereIn('orders.status', $this->paidStatuses())
            ->selectRaw('payments.method as method, COUNT(*) as transactions, COALESCE(SUM(payments.amount_due), 0) as total')
            ->groupBy('payments.method')
            ->get()
            ->keyBy('method');

        $revenue = (int) (DB::table('orders')
            ->whereBetween('business_date', [$period['start_date'], $period['end_date']])
            ->whereIn('status', $this->paidStatuses())
            ->sum('total'));

        return collect(PaymentMethod::cases())
            ->map(function (PaymentMethod $method) use ($rows, $revenue): array {
                $row = $rows->get($method->value);
                $total = (int) ($row->total ?? 0);

                return [
                    'key' => $method->value,
                    'label' => $method->label(),
                    'transactions' => (int) ($row->transactions ?? 0),
                    'total' => $total,
                    'percentage' => $revenue > 0 ? round($total / $revenue * 100, 1) : 0.0,
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<string, mixed>
     */
    private function chart(array $period): array
    {
        $singleDay = (bool) $period['is_single_day'];
        $sqlite = DB::connection()->getDriverName() === 'sqlite';

        $bucket = $singleDay
            ? ($sqlite
                ? "strftime('%H:00', COALESCE(paid_at, created_at))"
                : "DATE_FORMAT(COALESCE(paid_at, created_at), '%H:00')")
            : ($sqlite
                ? "strftime('%Y-%m-%d', business_date)"
                : "DATE_FORMAT(business_date, '%Y-%m-%d')");

        $rows = DB::table('orders')
            ->whereBetween('business_date', [$period['start_date'], $period['end_date']])
            ->whereIn('status', $this->paidStatuses())
            ->selectRaw($bucket.' as bucket, SUM(total) as value')
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->pluck('value', 'bucket');

        $points = [];

        if ($singleDay) {
            for ($hour = 0; $hour < 24; $hour++) {
                $key = sprintf('%02d:00', $hour);
                $points[] = ['label' => $key, 'value' => (int) ($rows[$key] ?? 0)];
            }
        } else {
            $cursor = $period['start']->copy();

            while ($cursor->lte($period['end'])) {
                $key = $cursor->toDateString();
                $points[] = [
                    'label' => $cursor->translatedFormat('d M'),
                    'label_full' => tanggal_id($cursor),
                    'value' => (int) ($rows[$key] ?? 0),
                ];
                $cursor->addDay();
            }
        }

        return [
            'type' => $singleDay ? 'hour' : 'day',
            'points' => $points,
            'max' => max(1, ...array_map(fn (array $point): int => $point['value'], $points)),
        ];
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<int, array<string, mixed>>
     */
    private function products(array $period): array
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.business_date', [$period['start_date'], $period['end_date']])
            ->whereIn('orders.status', $this->paidStatuses())
            ->selectRaw('order_items.product_id, MAX(order_items.name_snapshot) as name,
                SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.product_id')
            ->orderByDesc('quantity')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<int, array<string, mixed>>
     */
    private function categories(array $period): array
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('orders.business_date', [$period['start_date'], $period['end_date']])
            ->whereIn('orders.status', $this->paidStatuses())
            ->selectRaw('categories.id, categories.name,
                SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<int, array<string, mixed>>
     */
    private function shifts(array $period): array
    {
        $shifts = Shift::query()
            ->with('cashier:id,name')
            ->whereBetween('business_date', [$period['start_date'], $period['end_date']])
            ->orderByDesc('business_date')
            ->orderByDesc('opened_at')
            ->get();

        $shiftIds = $shifts->pluck('id')->all();

        $cashByShift = $shiftIds === []
            ? collect()
            : DB::table('payments')
                ->join('orders', 'orders.id', '=', 'payments.order_id')
                ->whereIn('orders.shift_id', $shiftIds)
                ->whereIn('orders.status', $this->paidStatuses())
                ->where('payments.method', PaymentMethod::Tunai->value)
                ->selectRaw('orders.shift_id, COALESCE(SUM(payments.amount_due), 0) as total')
                ->groupBy('orders.shift_id')
                ->pluck('total', 'shift_id');

        return $shifts
            ->map(fn (Shift $shift): array => [
                'id' => $shift->id,
                'business_date' => $shift->business_date->toDateString(),
                'cashier' => $shift->cashier?->name ?? '-',
                'opened_at' => $shift->opened_at,
                'closed_at' => $shift->closed_at,
                'opening_cash' => (int) $shift->opening_cash,
                'cash_sales' => $shift->cash_sales !== null
                    ? (int) $shift->cash_sales
                    : (int) ($cashByShift[$shift->id] ?? 0),
                'variance' => $shift->variance !== null ? (int) $shift->variance : null,
                'variance_note' => $shift->variance_note,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $period
     * @param  array<string, mixed>  $filters
     */
    private function transactions(array $period, array $filters, int $page): LengthAwarePaginator
    {
        return Order::query()
            ->with([
                'payment:id,order_id,method,amount_due,change_amount',
                'createdBy:id,name',
                'shift:id,business_date',
            ])
            ->whereBetween('business_date', [$period['start_date'], $period['end_date']])
            ->when($filters['method'] ?? null, fn ($query, string $method) => $query
                ->whereHas('payment', fn ($paymentQuery) => $paymentQuery->where('method', $method)))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderByDesc('business_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<string, mixed>
     */
    private function remember(array $period, callable $callback): array
    {
        if (! $period['is_past']) {
            return $callback();
        }

        $key = 'owner-report:'.sha1($period['start_date'].':'.$period['end_date']);

        return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), $callback);
    }

    /**
     * @return array<int, string>
     */
    private function paidStatuses(): array
    {
        return [
            OrderStatus::Antre->value,
            OrderStatus::Proses->value,
            OrderStatus::Selesai->value,
        ];
    }

    private function csvText(mixed $value): string
    {
        $text = str_replace(["\r", "\n"], ' ', (string) ($value ?? ''));

        if (preg_match('/^[=+\-@]/', $text) === 1) {
            $text = "'".$text;
        }

        return '"'.str_replace('"', '""', $text).'"';
    }
}
