<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        $users = User::query()
            ->orderBy('name')
            ->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['is_active' => true, 'role' => Role::Kasir]),
            'roles' => Role::cases(),
            'action' => route('admin.users.store'),
            'method' => 'POST',
            'title' => 'Tambah pengguna',
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::query()->create([
            'name' => $request->string('name')->toString(),
            'username' => $request->string('username')->toString(),
            'password' => $request->input('password'),
            'role' => $request->enum('role', Role::class),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit->log(
            action: 'user_created',
            user: $this->actor(),
            entityType: 'user',
            entityId: $user->id,
            meta: ['old' => null, 'new' => $this->snapshot($user)],
            ip: $request->ip(),
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::cases(),
            'action' => route('admin.users.update', $user),
            'method' => 'PATCH',
            'title' => 'Ubah pengguna',
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $actor = $this->actor();

        if ($user->is($actor) && ! $request->boolean('is_active')) {
            abort(403, 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        $old = $this->snapshot($user);

        $user->update([
            'name' => $request->string('name')->toString(),
            'username' => $request->string('username')->toString(),
            'role' => $request->enum('role', Role::class),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit->log(
            action: 'user_updated',
            user: $actor,
            entityType: 'user',
            entityId: $user->id,
            meta: ['old' => $old, 'new' => $this->snapshot($user)],
            ip: $request->ip(),
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $this->actor();

        if ($user->is($actor)) {
            abort(403, 'Anda tidak bisa menghapus akun sendiri.');
        }

        if ($this->hasTransactions($user)) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Pengguna sudah memiliki transaksi. Nonaktifkan saja akunnya.');
        }

        $old = $this->snapshot($user);
        $user->delete();

        $this->audit->log(
            action: 'user_deleted',
            user: $actor,
            entityType: 'user',
            entityId: $user->id,
            meta: ['old' => $old, 'new' => null],
            ip: $request->ip(),
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Pengguna berhasil dihapus.');
    }

    public function resetPassword(ResetPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'password' => $request->input('password'),
        ]);

        $this->audit->log(
            action: 'user_password_reset',
            user: $this->actor(),
            entityType: 'user',
            entityId: $user->id,
            meta: [
                'old' => ['password' => '[redacted]'],
                'new' => ['password' => '[redacted]'],
            ],
            ip: $request->ip(),
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Password pengguna berhasil direset.');
    }

    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role->value,
            'is_active' => $user->is_active,
        ];
    }

    private function hasTransactions(User $user): bool
    {
        return $user->shifts()->exists()
            || $user->createdOrders()->exists()
            || $user->cancelledOrders()->exists()
            || $user->paymentsReceived()->exists();
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
