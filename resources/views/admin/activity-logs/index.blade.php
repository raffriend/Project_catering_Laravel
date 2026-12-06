@extends('layouts.admin')

@section('title', 'Activity Log & Monitoring')
@section('page_title', 'Audit Log & Activity Monitoring')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL AKTIVITAS</small>
            <h3 class="fw-bold text-primary mt-1 mb-0">{{ number_format($totalLogs) }}</h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">AKTIVITAS HARI INI</small>
            <h3 class="fw-bold text-success mt-1 mb-0">{{ number_format($todayLogs) }}</h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">LOG AUTENTIKASI</small>
            <h3 class="fw-bold text-info mt-1 mb-0">{{ number_format($authLogs) }}</h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">PERUBAHAN DATA &amp; PESANAN</small>
            <h3 class="fw-bold text-warning mt-1 mb-0">{{ number_format($changeLogs) }}</h3>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-history text-primary me-2"></i>Pemantauan Aktivitas Pengguna</h5>
            <small class="text-muted">Catatan audit bersifat append-only (hanya baca) untuk menjaga integritas riwayat sistem.</small>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="row g-2 border-top pt-3">
        <div class="col-md-3">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari pengguna / deskripsi / IP..." value="{{ request('search') }}">
        </div>
        <div class="col-md-2">
            <select name="action" class="form-select form-select-sm">
                <option value="">Semua Aktivitas</option>
                @foreach($availableActions as $actionKey => $actionLabel)
                    <option value="{{ $actionKey }}" {{ request('action') === $actionKey ? 'selected' : '' }}>
                        {{ $actionLabel }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="role" class="form-select form-select-sm">
                <option value="">Semua Role</option>
                @foreach($availableRoles as $roleKey => $roleLabel)
                    <option value="{{ $roleKey }}" {{ request('role') === $roleKey ? 'selected' : '' }}>
                        {{ $roleLabel }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" title="Dari Tanggal">
        </div>
        <div class="col-md-2">
            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" title="Sampai Tanggal">
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill" title="Terapkan Filter">
                <i class="fa fa-filter"></i>
            </button>
            <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                <i class="fa fa-undo"></i>
            </a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Aktivitas</th>
                    <th>Deskripsi</th>
                    <th>Objek</th>
                    <th>Alamat IP</th>
                    <th class="text-center">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>
                            <small class="fw-semibold d-block">{{ $log->created_at ? $log->created_at->format('d/m/Y') : '-' }}</small>
                            <small class="text-muted">{{ $log->created_at ? $log->created_at->format('H:i:s') : '-' }}</small>
                        </td>
                        <td>
                            <strong>{{ $log->actor_display_name }}</strong>
                            @if($log->user)
                                <small class="d-block text-muted">{{ $log->user->email }}</small>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $log->role_label }}</span></td>
                        <td>{!! $log->action_badge !!}</td>
                        <td><small>{{ $log->description }}</small></td>
                        <td><code class="small">{{ $log->subject_display }}</code></td>
                        <td><small class="text-muted">{{ $log->ip_address ?? '-' }}</small></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#logModal{{ $log->id }}" title="Lihat Detail Perubahan">
                                <i class="fa fa-eye"></i>
                            </button>
                            <a href="{{ route('admin.activity-logs.show', $log->id) }}" class="btn btn-sm btn-outline-secondary" title="Halaman Detail">
                                <i class="fa fa-external-link-alt"></i>
                            </a>

                            <div class="modal fade text-start" id="logModal{{ $log->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header bg-dark text-white">
                                            <h5 class="modal-title text-white">
                                                <i class="fa fa-history text-warning me-2"></i>Detail Aktivitas #{{ $log->id }}
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3 mb-3 small">
                                                <div class="col-md-6">
                                                    <strong class="text-muted d-block">Pelaku:</strong>
                                                    <span>{{ $log->actor_display_name }} ({{ $log->role_label }})</span>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong class="text-muted d-block">Waktu &amp; IP:</strong>
                                                    <span>{{ $log->created_at ? $log->created_at->format('d F Y H:i:s') : '-' }} | {{ $log->ip_address ?? '-' }}</span>
                                                </div>
                                                <div class="col-12">
                                                    <strong class="text-muted d-block">Aktivitas &amp; Deskripsi:</strong>
                                                    {!! $log->action_badge !!} <span class="ms-1">{{ $log->description }}</span>
                                                </div>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <div class="border rounded p-3 bg-light h-100">
                                                        <strong class="small text-danger d-block mb-2">Nilai Sebelum (old_values)</strong>
                                                        @if(!empty($log->old_values))
                                                            <pre class="small mb-0">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                        @else
                                                            <span class="text-muted small">- Tidak ada -</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="border rounded p-3 bg-light h-100">
                                                        <strong class="small text-success d-block mb-2">Nilai Sesudah (new_values)</strong>
                                                        @if(!empty($log->new_values))
                                                            <pre class="small mb-0">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                        @else
                                                            <span class="text-muted small">- Tidak ada -</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            @if($log->user_agent)
                                                <div class="mt-3 small text-muted">
                                                    <strong>User Agent:</strong> {{ $log->user_agent }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa fa-clipboard-list fa-3x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">Belum ada catatan aktivitas yang sesuai filter.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</div>
@endsection
