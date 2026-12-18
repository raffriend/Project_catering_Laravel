@extends('layouts.admin')

@section('title', 'Dashboard Karyawan')
@section('page_title', 'Panel Operasional Karyawan')

@section('content')
<!-- Ringkasan Cepat Operasional -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Pesanan Masuk</span>
                    <h3 class="fw-bold mb-0 text-warning mt-1">{{ number_format($pendingOrdersCount) }}</h3>
                    <small class="text-muted">Menunggu konfirmasi</small>
                </div>
                <div class="rounded-circle p-3 bg-warning bg-opacity-10 text-warning">
                    <i class="fa fa-hourglass-half fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Verifikasi Bayar</span>
                    <h3 class="fw-bold mb-0 text-danger mt-1">{{ number_format($pendingPaymentsCount) }}</h3>
                    <small class="text-danger">{{ number_format($unpaidOrdersCount) }} pesanan belum lunas</small>
                </div>
                <div class="rounded-circle p-3 bg-danger bg-opacity-10 text-danger">
                    <i class="fa fa-money-check-alt fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Produksi Dapur</span>
                    <h3 class="fw-bold mb-0 text-primary mt-1">{{ number_format($confirmedCount + $processingCount) }}</h3>
                    <small class="text-muted">{{ number_format($totalPortions) }} porsi | {{ $urgentCount }} mendadak</small>
                </div>
                <div class="rounded-circle p-3 bg-primary bg-opacity-10 text-primary">
                    <i class="fa fa-fire fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Antar &amp; Ambil</span>
                    <h3 class="fw-bold mb-0 text-success mt-1">{{ number_format($readyForHandoffCount + $onDeliveryCount) }}</h3>
                    <small class="text-muted">Siap: {{ $readyForHandoffCount }} | Diantar: {{ $onDeliveryCount }}</small>
                </div>
                <div class="rounded-circle p-3 bg-success bg-opacity-10 text-success">
                    <i class="fa fa-truck fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BAGIAN 1: PESANAN & PEMBAYARAN -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4" id="bagian-pesanan">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-cash-register text-primary me-2"></i>1. Pesanan &amp; Pembayaran</h5>
            <small class="text-muted">Konfirmasi pesanan baru, verifikasi bukti pembayaran, dan pantau tagihan belum lunas</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-primary">
                <i class="fa fa-shopping-bag me-1"></i> Semua Pesanan
            </a>
            <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-danger">
                <i class="fa fa-money-check-alt me-1"></i> Semua Pembayaran
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <h6 class="fw-bold text-muted mb-2">Pesanan Menunggu Konfirmasi ({{ $pendingOrdersCount }})</h6>
            @if($pendingOrdersList->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Tgl Kirim</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingOrdersList as $pendingOrder)
                                <tr>
                                    <td>
                                        <strong class="text-primary">{{ $pendingOrder->order_number }}</strong>
                                        <div class="small">{!! $pendingOrder->delivery_method_badge !!}</div>
                                    </td>
                                    <td>
                                        <div>{{ $pendingOrder->customer_name }}</div>
                                        <small class="text-muted">{{ $pendingOrder->customer_phone }}</small>
                                    </td>
                                    <td><small>{{ $pendingOrder->delivery_date ? $pendingOrder->delivery_date->format('d/m/Y') : '-' }}</small></td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.orders.show', $pendingOrder->id) }}" class="btn btn-sm btn-outline-primary">Proses</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted small mb-0">Tidak ada pesanan menunggu konfirmasi saat ini.</p>
            @endif
        </div>

        <div class="col-lg-6">
            <h6 class="fw-bold text-muted mb-2">Pembayaran Menunggu Verifikasi ({{ $pendingPaymentsCount }})</h6>
            @if($pendingPaymentsList->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Bayar</th>
                                <th>Pesanan</th>
                                <th>Nominal</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingPaymentsList as $pendingPayment)
                                <tr>
                                    <td><strong>{{ $pendingPayment->payment_number }}</strong></td>
                                    <td><small class="text-muted">{{ $pendingPayment->order->order_number ?? '-' }}</small></td>
                                    <td><strong class="text-success">Rp {{ number_format($pendingPayment->amount, 0, ',', '.') }}</strong></td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.payments.show', $pendingPayment->id) }}" class="btn btn-sm btn-outline-danger">Verifikasi</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted small mb-0">Tidak ada bukti pembayaran yang menunggu verifikasi.</p>
            @endif
        </div>
    </div>
</div>

<!-- BAGIAN 2: PRODUKSI & PERSIAPAN PESANAN -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4" id="bagian-produksi">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-fire text-primary me-2"></i>2. Produksi &amp; Persiapan Pesanan</h5>
            <small class="text-muted">
                Terkonfirmasi: <strong>{{ $confirmedCount }}</strong> |
                Diproses: <strong>{{ $processingCount }}</strong> |
                Mendadak (&le; H-4): <strong class="text-danger">{{ $urgentCount }}</strong>
            </small>
        </div>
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
                    <th>Rincian Menu &amp; Porsi</th>
                    <th>Catatan Khusus</th>
                    <th>Status</th>
                    <th>Aksi Memasak</th>
                </tr>
            </thead>
            <tbody>
                @forelse($productionOrders as $order)
                    @php
                        $isUrgent = $order->delivery_date && $order->delivery_date->copy()->startOfDay()->lte($urgentCutoff);
                    @endphp
                    <tr class="{{ $isUrgent ? 'table-warning' : '' }}">
                        <td>
                            <strong class="text-primary">{{ $order->order_number }}</strong>
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                {!! $order->service_type_badge !!}
                                {!! $order->serving_type_badge !!}
                            </div>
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
                                        @if($item->variant)
                                            <span class="badge bg-info text-dark">{{ $item->variant }}</span>
                                        @endif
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
                                <form action="{{ route('employee.orders.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="diproses">
                                    <button type="submit" class="btn btn-sm btn-primary">Mulai Masak</button>
                                </form>
                            @elseif($order->status === 'diproses')
                                <form action="{{ route('employee.orders.status', $order->id) }}" method="POST">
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

<!-- BAGIAN 3: PENGANTARAN & PENGAMBILAN -->
<div class="card border-0 shadow-sm rounded-3 p-4" id="bagian-pengantaran">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-truck text-success me-2"></i>3. Pengantaran &amp; Pengambilan</h5>
            <small class="text-muted">
                Siap Diantar/Diambil: <strong>{{ $readyForHandoffCount }}</strong> |
                Sedang Diantar: <strong>{{ $onDeliveryCount }}</strong> |
                Diserahkan/Diambil: <strong>{{ $handedOverCount }}</strong>
            </small>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pesanan</th>
                    <th>Penerima &amp; Telepon</th>
                    <th>Metode &amp; Alamat</th>
                    <th>Jumlah Box / Porsi</th>
                    <th>Waktu Pengiriman</th>
                    <th>Status</th>
                    <th>Aksi Penyerahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveryOrders as $order)
                    <tr>
                        <td><strong class="text-primary">{{ $order->order_number }}</strong></td>
                        <td>
                            <strong>{{ $order->customer_name }}</strong>
                            <small class="d-block text-muted"><i class="fa fa-phone me-1"></i>{{ $order->customer_phone }}</small>
                        </td>
                        <td>
                            <div class="mb-1">{!! $order->delivery_method_badge !!}</div>
                            <small class="d-block">{{ $order->delivery_address_display }}</small>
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
                            @if(($order->metode_penyerahan ?: 'antar') === 'antar')
                                @if($order->status === 'siap')
                                    <form action="{{ route('employee.orders.status', $order->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="sedang_diantar">
                                        <button type="submit" class="btn btn-sm btn-warning text-dark">Antar Pesanan</button>
                                    </form>
                                @elseif(in_array($order->status, ['sedang_diantar', 'dikirim']))
                                    <form action="{{ route('employee.orders.status', $order->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="diserahkan">
                                        <button type="submit" class="btn btn-sm btn-success">Tandai Diserahkan</button>
                                    </form>
                                @elseif($order->status === 'diserahkan')
                                    <form action="{{ route('employee.orders.status', $order->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="selesai">
                                        <button type="submit" class="btn btn-sm btn-primary">Selesaikan Pesanan</button>
                                    </form>
                                @endif
                            @else
                                @if($order->status === 'siap')
                                    <form action="{{ route('employee.orders.status', $order->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="diambil_pelanggan">
                                        <button type="submit" class="btn btn-sm btn-success">Diambil Pelanggan</button>
                                    </form>
                                @elseif($order->status === 'diambil_pelanggan')
                                    <form action="{{ route('employee.orders.status', $order->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="selesai">
                                        <button type="submit" class="btn btn-sm btn-primary">Selesaikan Pesanan</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Belum ada pesanan yang siap diantar atau diambil.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
