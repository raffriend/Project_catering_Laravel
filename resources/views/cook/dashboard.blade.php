@extends('layouts.admin')

@section('title', 'Dashboard Produksi Dapur')
@section('page_title', 'Dashboard Produksi & Memasak')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">PESANAN TERKONFIRMASI</small>
            <h3 class="fw-bold text-info mt-1 mb-0">{{ $confirmedCount }}</h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">SEDANG DIPROSES</small>
            <h3 class="fw-bold text-primary mt-1 mb-0">{{ $processingCount }}</h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">PESANAN MENDADAK (&le; H-4)</small>
            <h3 class="fw-bold text-danger mt-1 mb-0">{{ $urgentCount }}</h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL PORSI PRODUKSI</small>
            <h3 class="fw-bold text-success mt-1 mb-0">{{ $totalPortions }} Porsi</h3>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h5 class="fw-bold mb-0"><i class="fa fa-fire text-primary me-2"></i>Daftar Pesanan untuk Dimasak</h5>
        <a href="{{ route('admin.production.schedule') }}" class="btn btn-sm btn-outline-primary">
            <i class="fa fa-calendar-alt me-1"></i> Jadwal Produksi Harian
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pesanan</th>
                    <th>Jadwal Kebutuhan</th>
                    <th>Rincian Menu & Porsi</th>
                    <th>Catatan Khusus</th>
                    <th>Status</th>
                    <th>Aksi Memasak</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    @php
                        $isUrgent = $order->delivery_date && $order->delivery_date->copy()->startOfDay()->lte($urgentCutoff);
                    @endphp
                    <tr class="{{ $isUrgent ? 'table-warning' : '' }}">
                        <td>
                            <strong class="text-primary">{{ $order->order_number }}</strong>
                            <div class="mt-1">{!! $order->service_type_badge !!}</div>
                            @if($isUrgent)
                                <div class="mt-1">
                                    <span class="badge bg-danger"><i class="fa fa-exclamation-triangle me-1"></i>Mendadak (&le; H-4)</span>
                                </div>
                            @endif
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
                                        @if($item->notes)
                                            <span class="text-muted fst-italic">({{ $item->notes }})</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <small class="text-muted d-block mt-1">Total: <strong>{{ $order->items->sum('quantity') }} porsi</strong></small>
                        </td>
                        <td><small class="text-muted">{{ $order->notes ?? '-' }}</small></td>
                        <td>{!! $order->status_badge !!}</td>
                        <td>
                            @if($order->status === 'dikonfirmasi')
                                <form action="{{ route('cook.orders.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="diproses">
                                    <button type="submit" class="btn btn-sm btn-primary">Mulai Masak</button>
                                </form>
                            @elseif($order->status === 'diproses')
                                <form action="{{ route('cook.orders.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="siap">
                                    <button type="submit" class="btn btn-sm btn-success">Selesai Masak</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada pesanan terkonfirmasi yang perlu dimasak.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
