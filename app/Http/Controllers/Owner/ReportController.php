<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ReportRequest;
use App\Models\Order;
use App\Services\ReportService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(ReportRequest $request): View
    {
        $filters = $request->filters();

        return view('owner.rekap', [
            'report' => $this->reports->report($filters, max(1, (int) $request->input('page', 1))),
            'exportUrl' => route('owner.rekap.export', $request->query()),
            'query' => $request->query(),
        ]);
    }

    public function export(ReportRequest $request): Response
    {
        $filters = $request->filters();
        $period = $this->reports->period($filters);
        $filename = 'rekap-'.$period['start_date'].'-'.$period['end_date'].'.csv';

        return response($this->reports->csv($filters), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function order(Order $order): View
    {
        return view('owner.order-detail', [
            'order' => $this->reports->orderDetail($order->id),
            'query' => request()->query(),
        ]);
    }
}
