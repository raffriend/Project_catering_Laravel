@extends('layouts.public')

@section('title', 'Pembayaran Pesanan - ' . $order->order_number)

@section('hero')
<div class="container-xxl py-5 bg-dark hero-header mb-5">
    <div class="container text-center my-5 pt-5 pb-4">
        <h1 class="display-3 text-white mb-3 animated slideInDown">Pembayaran Pesanan</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb justify-content-center text-uppercase">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                <li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item text-white active" aria-current="page">{{ $order->order_number }}</li>
            </ol>
        </nav>
    </div>
</div>
@endsection

@section('content')
@php
    $hasQris = $isQrisAvailable && $qrisDisplayUrl;
    $hasTransfer = ($bankAccounts ?? collect())->isNotEmpty();
    $hasCash = (bool) ($isCashEnabled ?? false);
    $defaultMethod = old('payment_method');
    if (!$defaultMethod) {
        $defaultMethod = $hasQris ? 'qris' : ($hasTransfer ? 'transfer' : ($hasCash ? 'cash' : 'qris'));
    }
@endphp

<div class="container-xxl py-5">
    <div class="container">
        <div class="row justify-content-center g-4">
            <!-- Left Column: Payment Methods & Form -->
            <div class="col-lg-7">
                <div class="card border-0 shadow rounded-3 overflow-hidden mb-4">
                    <div class="bg-dark text-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="bg-white rounded-3 px-2 py-1 d-inline-flex align-items-center justify-content-center shadow-sm">
                                <img src="{{ asset('img/logo-kedai-cv-agung.png') }}" alt="KEDAI CV AGUNG" style="height: 36px; width: auto; object-fit: contain;">
                            </span>
                            <div>
                                <small class="text-warning text-uppercase fw-bold d-block">Pembayaran Pesanan</small>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <h4 class="text-white fw-bold mb-0" id="paymentOrderNumber">{{ $order->order_number }}</h4>
                                    <button type="button" class="btn btn-sm btn-outline-light py-0 px-2 copy-order-btn" data-order-number="{{ $order->order_number }}" title="Salin Nomor Pesanan">
                                        <i class="fa fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary px-3 py-2 fs-6">Pilih Metode Pembayaran</span>
                            <div class="mt-2">
                                @if($latestPayment)
                                    {!! $latestPayment->status_badge !!}
                                @else
                                    <span class="badge bg-secondary">Menunggu Pembayaran</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        <!-- Total Nominal Banner -->
                        <div class="p-4 rounded-3 bg-light border border-primary border-2 text-center mb-4">
                            <small class="text-muted text-uppercase fw-bold d-block mb-1">Total yang Harus Dibayar</small>
                            <h1 class="text-primary fw-bold mb-1">
                                {{ $order->remainingPayment() > 0 && $order->payment_status !== 'lunas' ? $order->formatted_remaining : $order->formatted_total }}
                            </h1>
                            @if($order->payment_status === 'dp')
                                <div class="small text-muted mt-2">
                                    Total Tagihan: {{ $order->formatted_total }} • Sudah Terverifikasi: Rp {{ number_format($order->totalPaid(), 0, ',', '.') }}
                                </div>
                            @endif
                        </div>

                        <!-- Status Messages -->
                        @if($order->payment_status === 'lunas' || ($latestPayment && $latestPayment->status === \App\Models\Payment::STATUS_VERIFIED && $order->remainingPayment() <= 0))
                            <div class="alert alert-success border-success p-4 text-center mb-4">
                                <i class="fa fa-check-circle fa-3x text-success mb-2"></i>
                                <h5 class="fw-bold mb-1">TERVERIFIKASI — PEMBAYARAN LUNAS</h5>
                                <p class="small mb-3">Pembayaran Anda telah diverifikasi oleh Karyawan/Pemilik dan pesanan Anda masuk ke antrean proses.</p>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    <a href="{{ route('order.tracking', ['order_number' => $order->order_number]) }}" class="btn btn-success">
                                        <i class="fa fa-search-location me-1"></i> Lacak Pesanan
                                    </a>
                                    <a href="{{ route('order.summary', ['order_number' => $order->order_number]) }}" class="btn btn-outline-secondary">
                                        <i class="fa fa-receipt me-1"></i> Lihat Nota Pesanan
                                    </a>
                                </div>
                            </div>
                        @elseif($latestPayment && $latestPayment->status === \App\Models\Payment::STATUS_WAITING_VERIFICATION)
                            <div class="alert alert-warning border-warning p-4 mb-4">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="fa fa-hourglass-half fa-2x text-warning flex-shrink-0"></i>
                                    <div>
                                        <h6 class="fw-bold mb-1">
                                            {{ $latestPayment->payment_method === 'cash' ? 'PEMBAYARAN CASH / COD TERCATAT' : 'MENUNGGU VERIFIKASI' }}
                                        </h6>
                                        <p class="small mb-0">
                                            @if($latestPayment->payment_method === 'cash')
                                                Pilihan pembayaran tunai / COD (<code>{{ $latestPayment->payment_number }}</code>) telah dicatat. Silakan siapkan pembayaran tunai saat pesanan diterima atau diambil.
                                            @else
                                                Bukti pembayaran Anda (<code>{{ $latestPayment->payment_number }}</code>) telah diterima dan sedang diperiksa oleh Karyawan/Pemilik.
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                @if($latestPayment->proof_url)
                                    <div class="mt-3 text-center">
                                        <img src="{{ $latestPayment->proof_url }}" alt="Bukti Pembayaran Terunggah" class="img-fluid rounded border" style="max-height: 220px; object-fit: contain;">
                                    </div>
                                @endif
                            </div>
                        @else
                            @if($latestPayment && $latestPayment->status === \App\Models\Payment::STATUS_REJECTED)
                                <div class="alert alert-danger border-danger mb-4">
                                    <h6 class="fw-bold mb-1"><i class="fa fa-times-circle me-1"></i> Pembayaran Ditolak</h6>
                                    <p class="small mb-1">
                                        <strong>Alasan Penolakan:</strong>
                                        {{ $latestPayment->rejection_reason ?? $latestPayment->notes ?? 'Bukti pembayaran belum sesuai. Silakan kirim ulang pembayaran yang valid.' }}
                                    </p>
                                </div>
                            @endif

                            <!-- Tab Pemilihan Metode Pembayaran -->
                            <ul class="nav nav-pills nav-fill mb-4 bg-light p-2 rounded-3 border" id="paymentMethodTabs" role="tablist">
                                @if($hasQris)
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link fw-bold {{ $defaultMethod === 'qris' ? 'active' : '' }}" id="tab-qris" data-bs-toggle="pill" data-bs-target="#pane-qris" type="button" role="tab">
                                            <i class="fa fa-qrcode me-1"></i> QRIS
                                        </button>
                                    </li>
                                @endif
                                @if($hasTransfer)
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link fw-bold {{ $defaultMethod === 'transfer' ? 'active' : '' }}" id="tab-transfer" data-bs-toggle="pill" data-bs-target="#pane-transfer" type="button" role="tab">
                                            <i class="fa fa-university me-1"></i> Transfer Bank
                                        </button>
                                    </li>
                                @endif
                                @if($hasCash)
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link fw-bold {{ $defaultMethod === 'cash' ? 'active' : '' }}" id="tab-cash" data-bs-toggle="pill" data-bs-target="#pane-cash" type="button" role="tab">
                                            <i class="fa fa-money-bill-wave me-1"></i> Cash / COD
                                        </button>
                                    </li>
                                @endif
                            </ul>

                            <div class="tab-content" id="paymentMethodContent">
                                <!-- 1. TAB QRIS -->
                                @if($hasQris)
                                    <div class="tab-pane fade {{ $defaultMethod === 'qris' ? 'show active' : '' }}" id="pane-qris" role="tabpanel">
                                        <div class="text-center mb-4">
                                            <h6 class="fw-bold text-dark mb-2">{{ $qrisTitle }}</h6>
                                            <div class="d-inline-block p-3 bg-white border rounded-3 shadow-sm">
                                                <img src="{{ $qrisDisplayUrl }}" alt="{{ $qrisTitle }}" class="img-fluid rounded" style="max-height: 320px; object-fit: contain;">
                                            </div>
                                        </div>

                                        <div class="bg-light rounded-3 p-3 border mb-4">
                                            <h6 class="fw-bold mb-2 small"><i class="fa fa-list-ol text-primary me-2"></i>Petunjuk Pembayaran QRIS</h6>
                                            <ol class="mb-0 ps-3 small" style="line-height: 1.7;">
                                                <li>Buka aplikasi pembayaran yang mendukung QRIS.</li>
                                                <li>Scan gambar QRIS di atas dan pastikan nominal (<strong>{{ $order->remainingPayment() > 0 ? $order->formatted_remaining : $order->formatted_total }}</strong>).</li>
                                                <li>Selesaikan pembayaran lalu unggah bukti transaksi di bawah ini.</li>
                                            </ol>
                                        </div>

                                        <div class="p-4 border border-primary rounded-3 bg-white">
                                            <h6 class="fw-bold mb-3"><i class="fa fa-upload text-primary me-2"></i>Unggah Bukti Pembayaran QRIS</h6>
                                            <form action="{{ route('order.payment.submit', $order->order_number) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                <input type="hidden" name="payment_method" value="qris">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold small">Screenshot / Foto Bukti QRIS <span class="text-danger">*</span></label>
                                                    <input type="file" name="proof_image" class="form-control proof-input @error('proof_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" required>
                                                    <small class="text-muted">Format: JPG, JPEG, PNG, WEBP. Maksimal 3MB.</small>
                                                    @error('proof_image')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold small">Catatan Pembayaran (Opsional)</label>
                                                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: QRIS via GoPay / BCA Mobile">
                                                </div>
                                                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">
                                                    <i class="fa fa-paper-plane me-2"></i> KIRIM BUKTI PEMBAYARAN QRIS
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif

                                <!-- 2. TAB TRANSFER BANK -->
                                @if($hasTransfer)
                                    <div class="tab-pane fade {{ $defaultMethod === 'transfer' ? 'show active' : '' }}" id="pane-transfer" role="tabpanel">
                                        <h6 class="fw-bold mb-3"><i class="fa fa-university text-primary me-2"></i>Daftar Rekening Bank Resmi CV. Kedai Agung</h6>
                                        <div class="row g-3 mb-4">
                                            @foreach($bankAccounts as $bank)
                                                <div class="col-md-6">
                                                    <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                                                        <div>
                                                            <span class="badge bg-primary mb-2">{{ $bank->bank_name }}</span>
                                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                                <strong class="fs-5 text-dark">{{ $bank->account_number }}</strong>
                                                                <button type="button" class="btn btn-sm btn-outline-primary copy-bank-btn py-0 px-2" data-account="{{ $bank->account_number }}" title="Salin Nomor Rekening">
                                                                    <i class="fa fa-copy"></i> Salin
                                                                </button>
                                                            </div>
                                                            <small class="text-muted d-block mt-1">a.n. <strong>{{ $bank->account_holder }}</strong></small>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="p-4 border border-primary rounded-3 bg-white">
                                            <h6 class="fw-bold mb-3"><i class="fa fa-upload text-primary me-2"></i>Unggah Bukti Transfer Bank</h6>
                                            <form action="{{ route('order.payment.submit', $order->order_number) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                <input type="hidden" name="payment_method" value="transfer">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold small">Foto / Struk Bukti Transfer <span class="text-danger">*</span></label>
                                                    <input type="file" name="proof_image" class="form-control @error('proof_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" required>
                                                    <small class="text-muted">Format: JPG, JPEG, PNG, WEBP. Maksimal 3MB.</small>
                                                    @error('proof_image')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold small">Catatan Transfer (Opsional)</label>
                                                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: Transfer ke BCA a.n. Budi Santoso">
                                                </div>
                                                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">
                                                    <i class="fa fa-paper-plane me-2"></i> KIRIM BUKTI TRANSFER BANK
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif

                                <!-- 3. TAB CASH / COD -->
                                @if($hasCash)
                                    <div class="tab-pane fade {{ $defaultMethod === 'cash' ? 'show active' : '' }}" id="pane-cash" role="tabpanel">
                                        <div class="alert alert-success border-success mb-4">
                                            <h6 class="fw-bold mb-1"><i class="fa fa-money-bill-wave me-2"></i>Pembayaran Tunai / COD</h6>
                                            <p class="small mb-0">
                                                Anda dapat melakukan pembayaran tunai sebesar <strong>{{ $order->remainingPayment() > 0 ? $order->formatted_remaining : $order->formatted_total }}</strong> secara langsung kepada kurir saat pesanan diterima atau di kasir saat pesanan diambil di CV. Kedai Agung (tanpa perlu unggah bukti transfer).
                                            </p>
                                        </div>

                                        <div class="p-4 border border-success rounded-3 bg-white">
                                            <h6 class="fw-bold mb-3"><i class="fa fa-check-circle text-success me-2"></i>Konfirmasi Pembayaran Cash / COD</h6>
                                            <form action="{{ route('order.payment.submit', $order->order_number) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="payment_method" value="cash">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold small">Catatan untuk Kurir / Karyawan (Opsional)</label>
                                                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: Siapkan kembalian / bayar tunai di lokasi">
                                                </div>
                                                <button type="submit" class="btn btn-success w-100 py-3 fw-bold">
                                                    <i class="fa fa-check me-2"></i> PILIH PEMBAYARAN CASH / COD
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            @if(!$hasQris && !$hasTransfer && !$hasCash)
                                <div class="alert alert-warning text-center mb-0">
                                    <i class="fa fa-exclamation-triangle me-1"></i>
                                    Belum ada metode pembayaran yang aktif. Silakan hubungi CV. Kedai Agung.
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Details & Quick Actions -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
                    <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa fa-receipt text-primary me-2"></i>Rincian Pesanan</h5>

                    <div class="small mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Nomor Pesanan:</span>
                            <strong class="text-primary">{{ $order->order_number }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Pemesan:</span>
                            <strong>{{ $order->customer_name }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Penyerahan:</span>
                            <span>{!! $order->delivery_method_badge !!}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Jadwal:</span>
                            <strong>{{ $order->delivery_date ? $order->delivery_date->format('d M Y') : '-' }} • {{ $order->delivery_time ? date('H:i', strtotime($order->delivery_time)) . ' WIB' : '-' }}</strong>
                        </div>
                        <div class="mt-2 p-2 bg-light rounded">
                            <small class="text-muted d-block">{{ $order->metode_penyerahan === 'ambil' ? 'Lokasi Pengambilan:' : 'Alamat Pengiriman:' }}</small>
                            <strong>{{ $order->delivery_address_display }}</strong>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Menu / Paket</th>
                                    <th class="text-center">Porsi</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td>
                                            <strong class="d-block small">{{ $item->item_name }}</strong>
                                            @if($item->variant)
                                                <span class="badge bg-info text-dark" style="font-size: 0.7rem;">{{ $item->variant }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center small">{{ $item->quantity }}</td>
                                        <td class="text-end fw-bold small">{{ $item->formatted_subtotal }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                @if($order->discount_amount > 0)
                                    <tr>
                                        <th colspan="2" class="text-end small text-success">Diskon Promo:</th>
                                        <td class="text-end small text-success fw-bold">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                <tr class="table-active">
                                    <th colspan="2" class="text-end">Total:</th>
                                    <td class="text-end fw-bold text-primary">{{ $order->formatted_total }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if($order->bonus_info)
                        <div class="alert alert-warning border-warning small py-2 mb-3">
                            <i class="fa fa-gift text-danger me-1"></i> <strong>Bonus:</strong> {{ $order->bonus_info }}
                        </div>
                    @endif

                    <div class="d-grid gap-2">
                        <a href="{{ route('order.tracking', ['order_number' => $order->order_number]) }}" class="btn btn-outline-primary">
                            <i class="fa fa-search-location me-1"></i> Lacak Status Pesanan
                        </a>
                        <a href="{{ route('order.summary', ['order_number' => $order->order_number]) }}" class="btn btn-outline-secondary">
                            <i class="fa fa-file-invoice me-1"></i> Lihat Nota / Ringkasan
                        </a>
                        <a href="{{ route('customer.dashboard') }}" class="btn btn-light border">
                            <i class="fa fa-arrow-left me-1"></i> Ke Dashboard Saya
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.copy-order-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const code = btn.getAttribute('data-order-number');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code);
            }
        });
    });

    document.querySelectorAll('.copy-bank-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const acc = btn.getAttribute('data-account');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(acc).then(function () {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<i class="fa fa-check"></i> Disalin';
                    setTimeout(function () { btn.innerHTML = orig; }, 1800);
                });
            }
        });
    });
</script>
@endpush
