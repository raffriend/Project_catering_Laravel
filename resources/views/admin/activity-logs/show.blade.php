@extends('layouts.admin')

@section('title', 'Detail Activity Log #' . $activityLog->id)
@section('page_title', 'Detail Catatan Aktivitas #' . $activityLog->id)

@section('content')
<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-history text-primary me-2"></i>Ringkasan Audit Log</h5>
            <div>{!! $activityLog->action_badge !!}</div>
        </div>
        <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa fa-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <small class="text-muted d-block">Pengguna Pelaku</small>
            <strong>{{ $activityLog->actor_display_name }}</strong>
        </div>
        <div class="col-md-6">
            <small class="text-muted d-block">Role Saat Aktivitas</small>
            <span class="badge bg-light text-dark border">{{ $activityLog->role_label }}</span>
        </div>
        <div class="col-md-6">
            <small class="text-muted d-block">Waktu Aktivitas</small>
            <strong>{{ $activityLog->created_at ? $activityLog->created_at->format('d F Y, H:i:s') : '-' }}</strong>
        </div>
        <div class="col-md-6">
            <small class="text-muted d-block">Objek Terdampak</small>
            <code>{{ $activityLog->subject_display }}</code>
        </div>
        <div class="col-md-6">
            <small class="text-muted d-block">Alamat IP</small>
            <span>{{ $activityLog->ip_address ?? '-' }}</span>
        </div>
        <div class="col-md-6">
            <small class="text-muted d-block">User Agent</small>
            <small class="text-muted">{{ $activityLog->user_agent ?? '-' }}</small>
        </div>
        <div class="col-12">
            <small class="text-muted d-block">Deskripsi Aktivitas</small>
            <p class="mb-0">{{ $activityLog->description }}</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="border rounded p-3 bg-light h-100">
                <h6 class="fw-bold text-danger mb-2">Nilai Sebelum Perubahan</h6>
                @if(!empty($activityLog->old_values))
                    <pre class="small mb-0">{{ json_encode($activityLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <span class="text-muted small">- Tidak ada -</span>
                @endif
            </div>
        </div>
        <div class="col-md-6">
            <div class="border rounded p-3 bg-light h-100">
                <h6 class="fw-bold text-success mb-2">Nilai Sesudah Perubahan</h6>
                @if(!empty($activityLog->new_values))
                    <pre class="small mb-0">{{ json_encode($activityLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <span class="text-muted small">- Tidak ada -</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
