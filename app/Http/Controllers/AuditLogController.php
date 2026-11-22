<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\Audit\AuditLogFilterRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(AuditLogFilterRequest $request): View
    {
        $filters = $request->filters();

        return view('audit.index', [
            'logs' => $this->audit->listing($filters, max(1, (int) $request->input('page', 1))),
            'filters' => $filters,
            'actions' => AuditAction::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }
}
