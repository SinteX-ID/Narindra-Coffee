<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\ShiftStatus;
use App\Exceptions\ClosingException;
use App\Exceptions\ShiftNotOpenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\CloseShiftRequest;
use App\Models\Shift;
use App\Models\User;
use App\Services\ClosingService;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClosingController extends Controller
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly ClosingService $closing,
    ) {}

    public function index(): View|RedirectResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        try {
            $shift = $this->shifts->requireOpenShift($cashier);
        } catch (ShiftNotOpenException $exception) {
            return redirect()->route('kasir.index')
                ->with('error', $exception->getMessage());
        }

        $oldDenominations = collect(old('denominations', []))
            ->mapWithKeys(fn (array $row): array => [
                (int) ($row['denomination'] ?? 0) => (int) ($row['quantity'] ?? 0),
            ]);

        return view('kasir.closing', [
            'shift' => $shift,
            'preview' => $this->closing->preview($shift),
            'clientToken' => old('client_token', Str::uuid()->toString()),
            'oldDenominations' => $oldDenominations->all(),
            'oldNote' => old('variance_note', ''),
            'oldConfirm' => old('confirm_in_progress') === '1',
            'action' => route('kasir.closing.store', $shift),
            'paperWidth' => setting('paper_width', '58') === '80' ? 80 : 58,
        ]);
    }

    public function store(CloseShiftRequest $request, Shift $shift): RedirectResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        try {
            $this->closing->close(
                shift: $shift,
                cashier: $cashier,
                clientToken: $request->clientToken(),
                denominations: $request->rows(),
                varianceNote: $request->varianceNote(),
                confirmInProgress: $request->confirmInProgress(),
            );
        } catch (ClosingException $exception) {
            return redirect()->back()
                ->with('error', $exception->getMessage())
                ->withInput();
        }

        return redirect()->route('kasir.closing.summary', $shift)
            ->with('status', 'Shift berhasil ditutup.');
    }

    public function summary(Shift $shift): View|RedirectResponse
    {
        /** @var User $cashier */
        $cashier = auth()->user();

        abort_unless($shift->cashier_id === $cashier->id, 403, 'Shift ini bukan milik kasir yang sedang aktif.');

        if ($shift->status !== ShiftStatus::Closed) {
            return redirect()->route('kasir.closing.index')
                ->with('error', 'Shift ini belum ditutup.');
        }

        return view('kasir.closing-summary', [
            'summary' => $this->closing->summary($shift),
            'paperWidth' => setting('paper_width', '58') === '80' ? 80 : 58,
        ]);
    }
}
