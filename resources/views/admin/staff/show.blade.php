@extends('layouts.admin')

@section('title', 'Detail Akun Staf')
@section('page_title', 'Detail Akun Staf: ' . $staff->name)

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-3 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                <h5 class="fw-bold mb-0"><i class="fa fa-id-card text-primary me-2"></i>Informasi Akun Staf</h5>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.staff.edit', $staff->id) }}" class="btn btn-warning btn-sm text-dark fw-bold">
                        <i class="fa fa-edit me-1"></i> Edit Data &amp; Role
                    </a>
                    <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
                </div>
            </div>

            <table class="table table-borderless mb-0">
                <tr>
                    <th style="width: 180px;" class="text-muted">Nama Lengkap</th>
                    <td><strong>{{ $staff->name }}</strong></td>
                </tr>
                <tr>
                    <th class="text-muted">Alamat Email</th>
                    <td><code>{{ $staff->email }}</code></td>
                </tr>
                <tr>
                    <th class="text-muted">Nomor Telepon</th>
                    <td>{{ $staff->phone ?? '-' }}</td>
                </tr>
                <tr>
                    <th class="text-muted">Alamat</th>
                    <td>{{ $staff->address ?? '-' }}</td>
                </tr>
                <tr>
                    <th class="text-muted">Role</th>
                    <td>{!! $staff->role_badge !!}</td>
                </tr>
                <tr>
                    <th class="text-muted">Status Akun</th>
                    <td>{!! $staff->account_status_badge !!}</td>
                </tr>
                <tr>
                    <th class="text-muted">Tanggal Dibuat</th>
                    <td>{{ $staff->created_at ? $staff->created_at->format('d F Y, H:i') : '-' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
            <h5 class="fw-bold mb-3"><i class="fa fa-power-off text-primary me-2"></i>Status Aktif Akun</h5>
            <p class="small text-muted mb-3">
                @if($staff->isActive())
                    Akun staf saat ini <strong>Aktif</strong> dan dapat masuk ke sistem sesuai hak akses role-nya.
                @else
                    Akun staf saat ini <strong>Nonaktif</strong> dan diblokir dari login maupun sesi aktif.
                @endif
            </p>
            <form action="{{ route('admin.staff.toggle-status', $staff->id) }}" method="POST"
                  onsubmit="return confirm('{{ $staff->isActive() ? 'Yakin ingin menonaktifkan akun staf ini?' : 'Aktifkan kembali akun staf ini?' }}')">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn w-100 {{ $staff->isActive() ? 'btn-outline-danger' : 'btn-success' }}">
                    <i class="fa {{ $staff->isActive() ? 'fa-user-slash' : 'fa-user-check' }} me-1"></i>
                    {{ $staff->isActive() ? 'Nonaktifkan Akun Staf' : 'Aktifkan Kembali Akun Staf' }}
                </button>
            </form>
        </div>

        <div class="card border-0 shadow-sm rounded-3 p-4">
            <h5 class="fw-bold mb-3"><i class="fa fa-key text-primary me-2"></i>Reset Password Staf</h5>
            <form action="{{ route('admin.staff.reset-password', $staff->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="mb-3">
                    <label class="form-label fw-bold small">Password Baru <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" placeholder="Minimal 8 karakter" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="8" placeholder="Ulangi password baru" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fa fa-sync-alt me-1"></i> Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
