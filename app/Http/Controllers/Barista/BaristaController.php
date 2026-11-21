<?php

namespace App\Http\Controllers\Barista;

use App\Enums\Role;
use App\Exceptions\StatusConflictException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\BaristaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BaristaController extends Controller
{
    public function __construct(private readonly BaristaService $barista) {}

    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('barista.index', [
            'payload' => $this->barista->payload(),
            'canManage' => $user->role === Role::Barista,
            'pollInterval' => (int) setting('poll_interval_seconds', 4),
            'soundUrl' => asset('audio/order-new.wav'),
            'ordersUrl' => route('barista.orders'),
            'startUrlTemplate' => route('barista.orders.start', '__ID__'),
            'finishUrlTemplate' => route('barista.orders.finish', '__ID__'),
            'csrfToken' => csrf_token(),
        ]);
    }

    public function orders(Request $request): JsonResponse|Response
    {
        $payload = $this->barista->payload();
        $etag = (string) $payload['etag'];

        if ($request->header('If-None-Match') === $etag) {
            return response('', Response::HTTP_NOT_MODIFIED)
                ->header('ETag', $etag)
                ->header('Cache-Control', 'no-store');
        }

        return response()->json($payload)
            ->header('ETag', $etag)
            ->header('Cache-Control', 'no-store');
    }

    public function start(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless(auth()->user()->role === Role::Barista, 403);

        try {
            $updated = $this->barista->start($order);
        } catch (StatusConflictException $exception) {
            return $this->conflict($request, $exception, $order);
        }

        return $this->success($request, 'Order mulai diproses.', $updated);
    }

    public function finish(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless(auth()->user()->role === Role::Barista, 403);

        try {
            $updated = $this->barista->finish($order);
        } catch (StatusConflictException $exception) {
            return $this->conflict($request, $exception, $order);
        }

        return $this->success($request, 'Order selesai dibuat.', $updated);
    }

    private function success(Request $request, string $message, Order $order): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'order' => $this->barista->serialize($order),
            ]);
        }

        return redirect()->route('barista.index')->with('status', $message);
    }

    private function conflict(Request $request, StatusConflictException $exception, Order $order): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $exception->getMessage(),
                'order' => $this->barista->serialize($order->fresh()),
            ], Response::HTTP_CONFLICT);
        }

        return redirect()->route('barista.index')->with('error', $exception->getMessage());
    }
}
