@extends('layouts.admin')

@section('title', 'Dashboard Pengiriman')
@section('page_title', 'Dashboard Pengiriman Katering')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">MENUNGGU PENGANTARAN</small>
            <h3 class="fw-bold text-warning mt-1 mb-0">{{ $pendingDeliveryCount }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">SEDANG DIANTAR</small>
            <h3 class="fw-bold text-info mt-1 mb-0">{{ $onDeliveryCount }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">DISERAHKAN (MENUNGGU SELESAI)</small>
            <h3 class="fw-bold text-success mt-1 mb-0">{{ $handedOverCount }}</h3>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <h5 class="fw-bold mb-3"><i class="fa fa-truck text-primary me-2"></i>Daftar Pesanan untuk Diantar</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pesanan</th>
                    <th>Penerima & Telepon</th>
                    <th>Alamat & Catatan Lokasi</th>
                    <th>Jumlah Box / Porsi</th>
                    <th>Waktu Pengiriman</th>
                    <th>Status</th>
                    <th>Aksi Pengiriman</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><strong class="text-primary">{{ $order->order_number }}</strong></td>
                        <td>
                            <strong>{{ $order->customer_name }}</strong>
                            <small class="d-block text-muted"><i class="fa fa-phone me-1"></i>{{ $order->customer_phone }}</small>
                        </td>
                        <td>
                            <small class="d-block">{{ $order->delivery_address }}</small>
                            @if($order->notes)
                                <small class="text-muted fst-italic">Catatan: {{ $order->notes }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary">{{ $order->items->sum('quantity') }} Box / Porsi</span>
                            <small class="d-block text-muted mt-1">{{ $order->items->count() }} jenis item</small>
                        </td>
                        <td>
                            <strong>{{ $order->delivery_date ? $order->delivery_date->format('d/m/Y') : '-' }}</strong>
                            <small class="d-block text-muted">{{ $order->delivery_time ? date('H:i', strtotime($order->delivery_time)) . ' WIB' : '-' }}</small>
                        </td>
                        <td>{!! $order->status_badge !!}</td>
                        <td>
                            @if($order->status === 'siap')
                                <form action="{{ route('delivery.orders.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="sedang_diantar">
                                    <button type="submit" class="btn btn-sm btn-warning text-dark">Antar Pesanan</button>
                                </form>
                            @elseif(in_array($order->status, ['sedang_diantar', 'dikirim']))
                                <form action="{{ route('delivery.orders.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="diserahkan">
                                    <button type="submit" class="btn btn-sm btn-success">Tandai Diserahkan</button>
                                </form>
                            @elseif($order->status === 'diserahkan')
                                <form action="{{ route('delivery.orders.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="selesai">
                                    <button type="submit" class="btn btn-sm btn-primary">Selesaikan Pesanan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Belum ada pesanan yang perlu diantar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
