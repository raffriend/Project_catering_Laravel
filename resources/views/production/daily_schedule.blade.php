@extends('layouts.admin')

@section('title', 'Jadwal Produksi Harian')
@section('page_title', 'Jadwal Produksi Harian')

@section('content')
<!-- Filter Tanggal Produksi -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-calendar-day text-primary me-2"></i>Jadwal Produksi Tanggal: {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</h5>
            <small class="text-muted">Menampilkan pesanan terkonfirmasi, sedang diproses, dan siap berdasarkan tanggal kirim/produksi</small>
        </div>
        <form method="GET" action="{{ route('admin.production.schedule') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}" style="width: auto;">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa fa-filter me-1"></i> Tampilkan
            </button>
            <a href="{{ route('admin.production.schedule', ['date' => \Carbon\Carbon::today()->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">
                Hari Ini
            </a>
            <a href="{{ route('admin.production.schedule', ['date' => \Carbon\Carbon::tomorrow()->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">
                Besok
            </a>
        </form>
    </div>
</div>

<!-- Statistik Produksi -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">PESANAN DIKONFIRMASI</small>
            <h3 class="fw-bold text-info mt-1 mb-0">{{ $confirmedCount }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">SEDANG DIPROSES</small>
            <h3 class="fw-bold text-primary mt-1 mb-0">{{ $processingCount }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">SIAP</small>
            <h3 class="fw-bold text-success mt-1 mb-0">{{ $readyCount }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL PORSI</small>
            <h3 class="fw-bold text-success mt-1 mb-0">{{ $totalPortions }} Porsi</h3>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Ringkasan Total Porsi per Menu -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa fa-clipboard-list text-primary me-2"></i>Rekap Porsi per Menu / Paket</h5>
            @if(count($menuTotals) > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Menu / Paket</th>
                                <th class="text-end">Total Porsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($menuTotals as $menuName => $qty)
                                <tr>
                                    <td><strong>{{ $menuName }}</strong></td>
                                    <td class="text-end"><span class="badge bg-primary">{{ number_format($qty) }} porsi</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted small mb-0">Belum ada item menu yang perlu diproduksi pada tanggal ini.</p>
            @endif
        </div>
    </div>

    <!-- Daftar Pesanan Produksi -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fa fa-fire text-primary me-2"></i>Daftar Pesanan Produksi</h5>
                @if(Auth::user()->isCook() || Auth::user()->isOwner())
                    <a href="{{ route('cook.dashboard') }}" class="btn btn-sm btn-outline-primary">
                        <i class="fa fa-fire me-1"></i> Dashboard Cook
                    </a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Jadwal Kebutuhan</th>
                            <th>Rincian Menu &amp; Porsi</th>
                            <th>Catatan Khusus</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td>
                                    <strong class="text-primary">{{ $order->order_number }}</strong>
                                    <div class="mt-1 d-flex flex-wrap gap-1">
                                        {!! $order->service_type_badge !!}
                                        {!! $order->serving_type_badge !!}
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $order->delivery_date ? $order->delivery_date->format('d/m/Y') : '-' }}</strong>
                                    <small class="d-block text-muted">{{ $order->delivery_time ? date('H:i', strtotime($order->delivery_time)) . ' WIB' : '-' }}</small>
                                </td>
                                <td>
                                    <ul class="mb-0 ps-3 small">
                                        @foreach($order->items as $item)
                                            <li>
                                                <strong>{{ $item->quantity }}x</strong> {{ $item->item_name }}
                                                @if($item->variant)
                                                    <span class="badge bg-info text-dark">{{ $item->variant }}</span>
                                                @endif
                                                @if($item->notes)
                                                    <span class="text-muted fst-italic">({{ $item->notes }})</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td><small class="text-muted">{{ $order->notes ?? '-' }}</small></td>
                                <td>{!! $order->status_badge !!}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Tidak ada pesanan untuk tanggal ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
