<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function __construct(protected ActivityLogService $activityLog)
    {
    }
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $remember = $request->boolean('remember');
        $authenticated = Auth::attempt($credentials, $remember);

        if (!$authenticated) {
            $caseInsensitiveUser = User::whereRaw('LOWER(email) = ?', [$credentials['email']])->first();
            if ($caseInsensitiveUser && Hash::check($credentials['password'], $caseInsensitiveUser->password)) {
                Auth::login($caseInsensitiveUser, $remember);
                $authenticated = true;
            }
        }

        if ($authenticated) {
            $user = Auth::user();

            if (!$user->isActive()) {
                $this->activityLog->log(
                    'auth.login_blocked',
                    "Percobaan login ditolak karena akun {$user->email} berstatus nonaktif.",
                    $user,
                    null,
                    ['is_active' => false],
                    $user
                );

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi Pemilik (Owner).',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            $this->clearInaccessibleIntendedUrl($request, $user);

            $this->activityLog->log(
                'auth.login',
                "Pengguna {$user->name} ({$user->email}) berhasil login.",
                $user,
                null,
                ['role' => $user->role],
                $user
            );

            if ($user->isOwner()) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', 'Selamat datang kembali di Dashboard Pemilik, ' . $user->name . '!');
            }

            if ($user->isEmployee()) {
                return redirect()->intended(route('employee.dashboard'))
                    ->with('success', 'Selamat datang kembali di Panel Karyawan, ' . $user->name . '!');
            }

            return redirect()->intended(route($user->dashboardRoute()))
                ->with('success', 'Login berhasil! Selamat datang, ' . $user->name . '.');
        }

        $this->activityLog->log(
            'auth.login_failed',
            "Percobaan login gagal untuk email {$credentials['email']}.",
            null,
            null,
            ['email' => $credentials['email']],
            null
        );

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            $this->activityLog->log(
                'auth.logout',
                "Pengguna {$user->name} ({$user->email}) keluar dari sistem.",
                $user,
                null,
                null,
                $user
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar.');
    }

    protected function clearInaccessibleIntendedUrl(Request $request, User $user): void
    {
        $intended = $request->session()->get('url.intended');
        if (!$intended) {
            return;
        }

        $path = ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
        $basePath = trim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        if ($basePath !== '' && str_starts_with($path, $basePath . '/')) {
            $path = substr($path, strlen($basePath) + 1);
        }

        $forbidden = match (true) {
            str_starts_with($path, 'admin/production') => !($user->isOwner() || $user->isEmployee()),
            str_starts_with($path, 'admin/dashboard'),
            str_starts_with($path, 'admin/staff'),
            str_starts_with($path, 'admin/activity-logs'),
            str_starts_with($path, 'admin/categories'),
            str_starts_with($path, 'admin/menus'),
            str_starts_with($path, 'admin/daily-menus'),
            str_starts_with($path, 'admin/packages'),
            str_starts_with($path, 'admin/promotions'),
            str_starts_with($path, 'admin/reports') => !$user->isOwner(),
            str_starts_with($path, 'admin') => !$user->isManager(),
            str_starts_with($path, 'employee'),
            str_starts_with($path, 'cook'),
            str_starts_with($path, 'delivery') => !$user->isEmployee() && !$user->isOwner(),
            str_starts_with($path, 'customer') => !$user->isCustomer(),
            default => false,
        };

        if ($forbidden) {
            $request->session()->forget('url.intended');
        }
    }
}
