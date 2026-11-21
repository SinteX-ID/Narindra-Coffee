<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('username', 'password');
        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            $this->audit->log(
                action: 'login_failed',
                user: User::query()->where('username', $credentials['username'])->first(),
                meta: ['username' => $credentials['username'], 'reason' => 'throttled'],
                ip: $request->ip(),
            );

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'is_active' => true,
        ])) {
            RateLimiter::hit($key, 60);

            $this->audit->log(
                action: 'login_failed',
                user: User::query()->where('username', $credentials['username'])->first(),
                meta: ['username' => $credentials['username'], 'reason' => 'invalid_credentials'],
                ip: $request->ip(),
            );

            throw ValidationException::withMessages([
                'username' => 'Username atau password salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->role->home());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }

    private function throttleKey(LoginRequest $request): string
    {
        return 'login:'.sha1(
            mb_strtolower(trim((string) $request->input('username'))).'|'.$request->ip()
        );
    }
}
