@extends('layouts.admin')

@section('title', 'Kelola Akun Staf')
@section('page_title', 'Kelola Akun Staf & Role')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL AKUN STAF</small>
            <h3 class="fw-bold text-primary mt-1 mb-0">{{ $totalStaff }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">STAF AKTIF</small>
            <h3 class="fw-bold text-success mt-1 mb-0">{{ $activeStaff }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">STAF NONAKTIF</small>
            <h3 class="fw-bold text-danger mt-1 mb-0">{{ $inactiveStaff }}</h3>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-user-shield text-primary me-2"></i>Daftar Akun Staf Operasional</h5>
            <small class="text-muted">Kelola akun Admin, Kasir, Bagian Dapur (Cook), Pengiriman (Delivery), dan Admin Instansi</small>
        </div>
        <a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm px-3">
            <i class="fa fa-user-plus me-1"></i> Tambah Akun Staf
        </a>
    </div>

    <form method="GET" action="{{ route('admin.staff.index') }}" class="row g-2 border-top pt-3">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama atau email staf..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select form-select-sm">
                <option value="">Semua Role Staf</option>
                @foreach(\App\Models\User::STAFF_ROLES as $roleValue)
                    <option value="{{ $roleValue }}" {{ request('role') === $roleValue ? 'selected' : '' }}>
                        {{ \App\Models\User::ROLE_LABELS[$roleValue] ?? $roleValue }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status Akun</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th>Role</th>
                    <th>Status Akun</th>
                    <th>Tanggal Dibuat</th>
                    <th class="text-center" style="width: 210px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($staffMembers as $staff)
                    <tr>
                        <td><strong>{{ $staff->name }}</strong></td>
                        <td><code>{{ $staff->email }}</code></td>
                        <td>{{ $staff->phone ?? '-' }}</td>
                        <td>{!! $staff->role_badge !!}</td>
                        <td>{!! $staff->account_status_badge !!}</td>
                        <td><small class="text-muted">{{ $staff->created_at ? $staff->created_at->format('d/m/Y') : '-' }}</small></td>
                        <td class="text-center">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.staff.show', $staff->id) }}" class="btn btn-sm btn-outline-primary" title="Detail Staf">
                                    <i class="fa fa-eye"></i>
                                </a>
                                <a href="{{ route('admin.staff.edit', $staff->id) }}" class="btn btn-sm btn-outline-warning text-dark" title="Edit Akun">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <form action="{{ route('admin.staff.toggle-status', $staff->id) }}" method="POST"
                                      onsubmit="return confirm('{{ $staff->isActive() ? 'Nonaktifkan akun staf ' . addslashes($staff->name) . '? Pengguna tidak akan bisa login.' : 'Aktifkan kembali akun staf ' . addslashes($staff->name) . '?' }}')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm {{ $staff->isActive() ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $staff->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="fa {{ $staff->isActive() ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fa fa-users fa-3x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">Tidak ada akun staf yang sesuai filter.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $staffMembers->links() }}
    </div>
</div>
@endsection
