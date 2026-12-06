<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRoute());
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => Str::lower(trim((string) $request->input('email', ''))),
            'phone' => trim((string) $request->input('phone', '')),
            'address' => trim((string) $request->input('address', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'phone.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'password' => Hash::make($validated['password']),
                'role' => 'customer',
                'is_active' => true,
            ]);

            // Auto-create customer profile
            Customer::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'address' => $user->address,
                'customer_type' => 'individual',
                'is_regular' => false,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        app(ActivityLogService::class)->log(
            'auth.login',
            "Pelanggan baru {$user->name} ({$user->email}) berhasil mendaftar dan masuk ke sistem.",
            $user,
            null,
            ['role' => $user->role, 'registered' => true],
            $user
        );

        return redirect()->intended(route('order.form'))
            ->with('success', 'Pendaftaran akun berhasil! Selamat datang di CV. Kedai Agung. Silakan lanjutkan pemesanan Anda.');
    }
}
