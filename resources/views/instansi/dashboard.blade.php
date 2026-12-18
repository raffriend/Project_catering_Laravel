@extends('layouts.admin')

@section('title', 'Dashboard Admin Instansi')
@section('page_title', 'Dashboard Pesanan Katering Instansi')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">PESANAN INSTANSI</small>
            <h3 class="fw-bold text-primary mt-1 mb-0">{{ $totalOrders }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL PORSI</small>
            <h3 class="fw-bold text-info mt-1 mb-0">{{ $totalPortions }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL TAGIHAN</small>
            <h4 class="fw-bold text-dark mt-1 mb-0">Rp {{ number_format($totalBilled, 0, ',', '.') }}</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 bg-white">
            <small class="text-muted fw-bold">SUDAH DIBAYAR</small>
            <h4 class="fw-bold text-success mt-1 mb-0">Rp {{ number_format($totalPaid, 0, ',', '.') }}</h4>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <h5 class="fw-bold mb-3"><i class="fa fa-building text-primary me-2"></i>Daftar Pesanan Instansi Anda</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pesanan</th>
                    <th>Instansi & Jadwal</th>
                    <th>Rincian Menu & Porsi</th>
                    <th>Tagihan & Pembayaran</th>
                    <th>Status</th>
                    <th>Ajukan Perubahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><strong class="text-primary">{{ $order->order_number }}</strong></td>
                        <td>
                            <strong>{{ $order->institution_name ?? $order->customer_name }}</strong>
                            <small class="d-block text-muted">{{ $order->schedule_info ?? '-' }}</small>
                        </td>
                        <td>
                            <ul class="mb-0 ps-3 small">
                                @foreach($order->items as $item)
                                    <li>
                                        <strong>{{ $item->quantity }}x</strong> {{ $item->item_name }}
                                        @if($item->variant)
                                            <span class="badge bg-info text-dark">{{ $item->variant }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td>
                            <strong>{{ $order->formatted_total }}</strong>
                            <div class="mt-1">{!! $order->payment_status_badge !!}</div>
                        </td>
                        <td>{!! $order->status_badge !!}</td>
                        <td>
                            <form action="{{ route('instansi.orders.request-change', $order->id) }}" method="POST" class="d-flex gap-1">
                                @csrf
                                <input type="text" name="change_note" class="form-control form-control-sm" placeholder="Ubah porsi/menu..." required>
                                <button type="submit" class="btn btn-sm btn-outline-primary">Kirim</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada pesanan instansi yang terhubung dengan akun Anda.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
