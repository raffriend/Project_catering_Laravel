@extends('layouts.admin')

@section('title', 'Modul Karyawan')
@section('page_title', 'Modul Karyawan & Operasional Divisi')

@section('content')
<!-- Row 1: Statistik Karyawan -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Total Karyawan</span>
                    <h3 class="fw-bold mb-0 text-primary mt-1">{{ number_format($totalEmployees) }}</h3>
                    <small class="text-muted">Seluruh divisi operasional</small>
                </div>
                <div class="rounded-circle p-3 bg-primary bg-opacity-10 text-primary">
                    <i class="fa fa-users fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Karyawan Aktif</span>
                    <h3 class="fw-bold mb-0 text-success mt-1">{{ number_format($activeEmployees) }}</h3>
                    <small class="text-danger">{{ number_format($inactiveEmployees) }} akun nonaktif</small>
                </div>
                <div class="rounded-circle p-3 bg-success bg-opacity-10 text-success">
                    <i class="fa fa-user-check fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Dapur & Pengiriman</span>
                    <h3 class="fw-bold mb-0 text-info mt-1">{{ number_format(($roleCounts['cook'] ?? 0) + ($roleCounts['delivery'] ?? 0)) }}</h3>
                    <small class="text-muted">Cook: {{ $roleCounts['cook'] ?? 0 }} | Delivery: {{ $roleCounts['delivery'] ?? 0 }}</small>
                </div>
                <div class="rounded-circle p-3 bg-info bg-opacity-10 text-info">
                    <i class="fa fa-utensils fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Admin, Kasir & Instansi</span>
                    <h3 class="fw-bold mb-0 text-dark mt-1">{{ number_format(($roleCounts['admin'] ?? 0) + ($roleCounts['cashier'] ?? 0) + ($roleCounts['instansi_admin'] ?? 0)) }}</h3>
                    <small class="text-muted">
                        Admin: {{ $roleCounts['admin'] ?? 0 }} | Kasir: {{ $roleCounts['cashier'] ?? 0 }} | Instansi: {{ $roleCounts['instansi_admin'] ?? 0 }}
                    </small>
                </div>
                <div class="rounded-circle p-3 bg-warning bg-opacity-10 text-warning">
                    <i class="fa fa-user-tie fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Beban Kerja Operasional Divisi & Tautan Cepat -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="badge bg-info text-dark mb-2">Divisi Kasir & Administrasi</span>
                    <h5 class="fw-bold mb-1">Antrean Konfirmasi & Bayar</h5>
                </div>
                <i class="fa fa-cash-register fa-lg text-info"></i>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Pesanan Menunggu Konfirmasi</span>
                <strong class="text-warning">{{ number_format($cashierPendingOrders) }} pesanan</strong>
            </div>
            <div class="d-flex justify-content-between py-2 mb-3">
                <span class="text-muted">Pesanan Aktif Belum Lunas</span>
                <strong class="text-danger">{{ number_format($cashierUnpaidOrders) }} pesanan</strong>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-auto">
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-primary">
                    <i class="fa fa-shopping-bag me-1"></i> Daftar Pesanan
                </a>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fa fa-money-check-alt me-1"></i> Pembayaran
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="badge bg-primary mb-2">Divisi Dapur / Cook</span>
                    <h5 class="fw-bold mb-1">Antrean Produksi Katering</h5>
                </div>
                <i class="fa fa-fire fa-lg text-primary"></i>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Siap Dimasak (Dikonfirmasi)</span>
                <strong class="text-info">{{ number_format($cookConfirmedOrders) }} pesanan</strong>
            </div>
            <div class="d-flex justify-content-between py-2 mb-3">
                <span class="text-muted">Sedang Diproses / Dimasak</span>
                <strong class="text-primary">{{ number_format($cookProcessingOrders) }} pesanan</strong>
            </div>
            <div class="mt-auto">
                @if(Auth::user()->isOwner())
                    <a href="{{ route('cook.dashboard') }}" class="btn btn-sm btn-primary">
                        <i class="fa fa-fire me-1"></i> Cook Dashboard
                    </a>
                @else
                    <span class="text-muted small"><i class="fa fa-info-circle me-1"></i> Akses khusus Owner / Cook</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="badge bg-success mb-2">Divisi Pengiriman / Delivery</span>
                    <h5 class="fw-bold mb-1">Antrean Pengantaran</h5>
                </div>
                <i class="fa fa-truck fa-lg text-success"></i>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Siap Diantar (Antar)</span>
                <strong class="text-warning">{{ number_format($deliveryReadyOrders) }} pesanan</strong>
            </div>
            <div class="d-flex justify-content-between py-2 mb-3">
                <span class="text-muted">Sedang Dalam Perjalanan</span>
                <strong class="text-success">{{ number_format($deliveryOnWayOrders) }} pesanan</strong>
            </div>
            <div class="mt-auto">
                @if(Auth::user()->isOwner())
                    <a href="{{ route('delivery.dashboard') }}" class="btn btn-sm btn-success">
                        <i class="fa fa-truck me-1"></i> Delivery Dashboard
                    </a>
                @else
                    <span class="text-muted small"><i class="fa fa-info-circle me-1"></i> Akses khusus Owner / Delivery</span>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Row 2B: Pembagian Tugas Karyawan per Divisi (F-05) -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-tasks text-primary me-2"></i>Pembagian Tugas Karyawan per Divisi</h5>
            <small class="text-muted">Pemetaan tugas operasional aktif berdasarkan peran dan status pesanan saat ini</small>
        </div>
        @if(Auth::user()->isOwner())
            <a href="{{ route('admin.production.schedule') }}" class="btn btn-sm btn-outline-primary">
                <i class="fa fa-calendar-alt me-1"></i> Jadwal Produksi Harian
            </a>
        @endif
    </div>

    <div class="row g-4">
        <!-- Tugas Kasir -->
        <div class="col-lg-4">
            <div class="border rounded-3 p-3 h-100 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-info text-dark">Kasir (cashier)</span>
                    <small class="text-muted">{{ $cashierPendingPaymentsCount }} bukti bayar pending</small>
                </div>
                <div class="small mb-2">
                    <strong>Petugas Aktif:</strong>
                    @if(($divisionStaff['cashier'] ?? collect())->isNotEmpty())
                        {{ $divisionStaff['cashier']->pluck('name')->implode(', ') }}
                    @else
                        <span class="text-muted">Belum ada staf kasir aktif</span>
                    @endif
                </div>
                <p class="small text-muted mb-2">Tugas: Konfirmasi pesanan masuk (`menunggu_konfirmasi`) &amp; verifikasi pembayaran (`belum_bayar`/`dp`).</p>
                <div class="list-group list-group-flush bg-white rounded border">
                    @forelse($cashierTasks as $task)
                        <a href="{{ route('admin.orders.show', $task->id) }}" class="list-group-item list-group-item-action py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small text-primary">{{ $task->order_number }}</strong>
                                {!! $task->payment_status_badge !!}
                            </div>
                            <small class="text-muted d-block">{{ $task->customer_name }} &bull; {!! $task->status_badge !!}</small>
                        </a>
                    @empty
                        <div class="p-3 text-center text-muted small">Tidak ada tugas kasir aktif.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Tugas Cook -->
        <div class="col-lg-4">
            <div class="border rounded-3 p-3 h-100 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-primary">Dapur / Cook (cook)</span>
                    <small class="text-muted">{{ $cookConfirmedOrders + $cookProcessingOrders }} pesanan</small>
                </div>
                <div class="small mb-2">
                    <strong>Petugas Aktif:</strong>
                    @if(($divisionStaff['cook'] ?? collect())->isNotEmpty())
                        {{ $divisionStaff['cook']->pluck('name')->implode(', ') }}
                    @else
                        <span class="text-muted">Belum ada staf dapur aktif</span>
                    @endif
                </div>
                <p class="small text-muted mb-2">Tugas: Memasak &amp; menyiapkan pesanan berstatus `dikonfirmasi` dan `diproses`.</p>
                <div class="list-group list-group-flush bg-white rounded border">
                    @forelse($cookTasks as $task)
                        <a href="{{ route('admin.orders.show', $task->id) }}" class="list-group-item list-group-item-action py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small text-primary">{{ $task->order_number }}</strong>
                                <span class="badge bg-secondary">{{ $task->items->sum('quantity') }} porsi</span>
                            </div>
                            <small class="text-muted d-block">
                                Kirim: {{ $task->delivery_date ? $task->delivery_date->format('d/m/Y') : '-' }} &bull; {!! $task->status_badge !!}
                            </small>
                        </a>
                    @empty
                        <div class="p-3 text-center text-muted small">Tidak ada tugas produksi aktif.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Tugas Delivery -->
        <div class="col-lg-4">
            <div class="border rounded-3 p-3 h-100 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-success">Pengiriman (delivery)</span>
                    <small class="text-muted">{{ $deliveryReadyOrders + $deliveryOnWayOrders }} pesanan</small>
                </div>
                <div class="small mb-2">
                    <strong>Petugas Aktif:</strong>
                    @if(($divisionStaff['delivery'] ?? collect())->isNotEmpty())
                        {{ $divisionStaff['delivery']->pluck('name')->implode(', ') }}
                    @else
                        <span class="text-muted">Belum ada staf pengiriman aktif</span>
                    @endif
                </div>
                <p class="small text-muted mb-2">Tugas: Mengantar pesanan metode `antar` berstatus `siap` dan `sedang_diantar`.</p>
                <div class="list-group list-group-flush bg-white rounded border">
                    @forelse($deliveryTasks as $task)
                        <a href="{{ route('admin.orders.show', $task->id) }}" class="list-group-item list-group-item-action py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small text-primary">{{ $task->order_number }}</strong>
                                <span class="badge bg-primary">{{ $task->items->sum('quantity') }} box</span>
                            </div>
                            <small class="text-muted d-block">{{ $task->customer_name }} &bull; {!! $task->status_badge !!}</small>
                        </a>
                    @empty
                        <div class="p-3 text-center text-muted small">Tidak ada tugas pengantaran aktif.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Filter & Header Daftar Karyawan -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-id-badge text-primary me-2"></i>Direktori Karyawan Operasional</h5>
            <small class="text-muted">Menampilkan daftar karyawan aktif dan nonaktif berdasarkan divisi/role pada CV. Kedai Agung</small>
        </div>
        @if(Auth::user()->isStrictOwner())
            <a href="{{ route('admin.staff.index') }}" class="btn btn-warning btn-sm text-dark fw-bold px-3">
                <i class="fa fa-user-shield me-1"></i> Manajemen Akun Staf
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.karyawan.index') }}" class="row g-2 border-top pt-3">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama, email, atau nomor telepon..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select form-select-sm">
                <option value="">Semua Role / Divisi</option>
                @foreach(\App\Models\User::STAFF_ROLES as $roleValue)
                    <option value="{{ $roleValue }}" {{ request('role') === $roleValue ? 'selected' : '' }}>
                        {{ \App\Models\User::ROLE_LABELS[$roleValue] ?? $roleValue }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <a href="{{ route('admin.karyawan.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Row 4: Tabel Daftar Karyawan -->
<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama Karyawan</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th>Divisi / Role</th>
                    <th>Status Akun</th>
                    <th>Alamat</th>
                    @if(Auth::user()->isStrictOwner())
                        <th class="text-center">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $employee)
                    <tr>
                        <td><strong>{{ $employee->name }}</strong></td>
                        <td><code>{{ $employee->email }}</code></td>
                        <td>{{ $employee->phone ?? '-' }}</td>
                        <td>{!! $employee->role_badge !!}</td>
                        <td>{!! $employee->account_status_badge !!}</td>
                        <td><small class="text-muted">{{ $employee->address ?? '-' }}</small></td>
                        @if(Auth::user()->isStrictOwner())
                            <td class="text-center">
                                <a href="{{ route('admin.staff.show', $employee->id) }}" class="btn btn-sm btn-outline-primary" title="Detail Akun Staf">
                                    <i class="fa fa-eye"></i>
                                </a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ Auth::user()->isStrictOwner() ? 7 : 6 }}" class="text-center py-4 text-muted">
                            Tidak ada data karyawan yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($employees->hasPages())
        <div class="mt-3">
            {{ $employees->links() }}
        </div>
    @endif
</div>
@endsection
