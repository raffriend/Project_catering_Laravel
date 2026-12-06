<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function __construct(protected ActivityLogService $activityLog)
    {
    }
    protected function ensureAuthorizedOwner(): void
    {
        if (!Auth::check() || !Auth::user()->isStrictOwner()) {
            abort(403, 'Akses ditolak. Fitur pengelolaan akun staf hanya dapat diakses oleh Pemilik (Owner).');
        }
    }

    protected function ensureManageableStaff(User $staff): void
    {
        $this->ensureAuthorizedOwner();

        if ($staff->id === Auth::id()) {
            abort(403, 'Anda tidak dapat mengubah akun Anda sendiri melalui fitur pengelolaan staf.');
        }

        if ($staff->isStrictOwner()) {
            abort(403, 'Akun Owner utama tidak dapat diubah atau dinonaktifkan melalui fitur pengelolaan staf.');
        }

        if (!in_array($staff->role, User::STAFF_ROLES, true)) {
            abort(404, 'Akun staf tidak ditemukan.');
        }
    }

    public function index(Request $request)
    {
        $this->ensureAuthorizedOwner();

        $query = User::whereIn('role', User::STAFF_ROLES);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && in_array($request->role, User::STAFF_ROLES, true)) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $staffMembers = $query->latest()->paginate(10)->withQueryString();

        $totalStaff = User::whereIn('role', User::STAFF_ROLES)->count();
        $activeStaff = User::whereIn('role', User::STAFF_ROLES)->where('is_active', true)->count();
        $inactiveStaff = User::whereIn('role', User::STAFF_ROLES)->where('is_active', false)->count();

        return view('admin.staff.index', compact(
            'staffMembers',
            'totalStaff',
            'activeStaff',
            'inactiveStaff'
        ));
    }

    public function create()
    {
        $this->ensureAuthorizedOwner();
        return view('admin.staff.create');
    }

    public function store(Request $request)
    {
        $this->ensureAuthorizedOwner();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'role' => ['required', Rule::in(User::STAFF_ROLES)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama lengkap staf wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar pada akun lain.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'role.required' => 'Role staf wajib dipilih.',
            'role.in' => 'Role staf yang dipilih tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $staff = DB::transaction(function () use ($validated) {
            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'role' => $validated['role'],
                'is_active' => true,
                'password' => Hash::make($validated['password']),
            ]);
        });

        $this->activityLog->log(
            'staff.created',
            "Akun staf baru dibuat: {$staff->name} ({$staff->email}) dengan role {$staff->role}.",
            $staff,
            null,
            [
                'name' => $staff->name,
                'email' => $staff->email,
                'phone' => $staff->phone,
                'address' => $staff->address,
                'role' => $staff->role,
                'is_active' => true,
            ]
        );

        return redirect()->route('admin.staff.index')
            ->with('success', "Akun staf {$staff->name} ({$staff->role_label}) berhasil dibuat.");
    }

    public function show(User $staff)
    {
        $this->ensureManageableStaff($staff);

        return view('admin.staff.show', compact('staff'));
    }

    public function edit(User $staff)
    {
        $this->ensureManageableStaff($staff);

        return view('admin.staff.edit', compact('staff'));
    }

    public function update(Request $request, User $staff)
    {
        $this->ensureManageableStaff($staff);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff->id),
            ],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'role' => ['required', Rule::in(User::STAFF_ROLES)],
        ], [
            'name.required' => 'Nama lengkap staf wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'role.required' => 'Role staf wajib dipilih.',
            'role.in' => 'Role staf yang dipilih tidak valid.',
        ]);

        $changes = DB::transaction(function () use ($staff, $validated) {
            $freshStaff = User::whereKey($staff->getKey())->lockForUpdate()->firstOrFail();
            $before = $freshStaff->only(['name', 'email', 'phone', 'address', 'role']);

            $freshStaff->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'role' => $validated['role'],
            ]);

            return [
                'staff' => $freshStaff,
                'before' => $before,
                'after' => $freshStaff->only(['name', 'email', 'phone', 'address', 'role']),
            ];
        });

        $updated = $changes['staff'];
        $before = $changes['before'];
        $after = $changes['after'];

        $oldInfo = [];
        $newInfo = [];
        foreach (['name', 'email', 'phone', 'address'] as $field) {
            if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                $oldInfo[$field] = $before[$field] ?? null;
                $newInfo[$field] = $after[$field] ?? null;
            }
        }

        if (!empty($newInfo)) {
            $this->activityLog->log(
                'staff.updated',
                "Data akun staf {$updated->name} ({$updated->email}) diperbarui.",
                $updated,
                $oldInfo,
                $newInfo
            );
        }

        if (($before['role'] ?? null) !== ($after['role'] ?? null)) {
            $this->activityLog->log(
                'staff.role_changed',
                "Role staf {$updated->name} ({$updated->email}) diubah dari {$before['role']} menjadi {$after['role']}.",
                $updated,
                ['role' => $before['role']],
                ['role' => $after['role']]
            );
        }

        return redirect()->route('admin.staff.show', $staff->id)
            ->with('success', "Informasi akun staf {$staff->fresh()->name} berhasil diperbarui.");
    }

    public function toggleStatus(User $staff)
    {
        $this->ensureManageableStaff($staff);

        $toggleResult = DB::transaction(function () use ($staff) {
            $freshStaff = User::whereKey($staff->getKey())->lockForUpdate()->firstOrFail();
            $previousActive = $freshStaff->isActive();
            $freshStaff->is_active = !$previousActive;
            $freshStaff->save();

            if (!$freshStaff->is_active && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $freshStaff->id)->delete();
            }

            return [
                'staff' => $freshStaff,
                'previous' => $previousActive,
            ];
        });

        $updatedStaff = $toggleResult['staff'];
        $wasActive = $toggleResult['previous'];
        $statusLabel = $updatedStaff->isActive() ? 'diaktifkan kembali' : 'dinonaktifkan';

        $this->activityLog->log(
            $updatedStaff->isActive() ? 'staff.activated' : 'staff.deactivated',
            "Akun staf {$updatedStaff->name} ({$updatedStaff->email}) {$statusLabel}.",
            $updatedStaff,
            ['is_active' => $wasActive],
            ['is_active' => $updatedStaff->isActive()]
        );

        return back()->with('success', "Akun staf {$updatedStaff->name} berhasil {$statusLabel}.");
    }

    public function resetPassword(Request $request, User $staff)
    {
        $this->ensureManageableStaff($staff);

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        DB::transaction(function () use ($staff, $validated) {
            $freshStaff = User::whereKey($staff->getKey())->lockForUpdate()->firstOrFail();
            $freshStaff->update([
                'password' => Hash::make($validated['password']),
            ]);
        });

        $this->activityLog->log(
            'staff.password_reset',
            "Password akun staf {$staff->name} ({$staff->email}) direset oleh Owner.",
            $staff,
            null,
            null
        );

        return back()->with('success', "Password untuk akun staf {$staff->name} berhasil diperbarui.");
    }
}
