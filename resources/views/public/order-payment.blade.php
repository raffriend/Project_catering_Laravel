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
<div class="container-xxl py-5">
    <div class="container">
        <div class="row justify-content-center g-4">
            <!-- Left / Main Grab-style QRIS Payment Card -->
            <div class="col-lg-7">
                <div class="card border-0 shadow rounded-3 overflow-hidden mb-4">
                    <div class="bg-dark text-white p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <small class="text-warning text-uppercase fw-bold d-block">Pembayaran Pesanan</small>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <h4 class="text-white fw-bold mb-0" id="paymentOrderNumber">{{ $order->order_number }}</h4>
                                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2 copy-order-btn" data-order-number="{{ $order->order_number }}" title="Salin Nomor Pesanan">
                                    <i class="fa fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary px-3 py-2 fs-6">Metode Pembayaran: QRIS</span>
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
                            <small class="text-muted text-uppercase fw-bold d-block mb-1">Total Pembayaran</small>
                            <h1 class="text-primary fw-bold mb-1">
                                {{ $order->remainingPayment() > 0 && $order->payment_status !== 'lunas' ? $order->formatted_remaining : $order->formatted_total }}
                            </h1>
                            <span class="badge bg-dark">Metode Pembayaran: QRIS</span>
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
                                <p class="small mb-3">Pembayaran Anda telah diverifikasi oleh Manager/Kasir dan pesanan Anda masuk ke antrean proses.</p>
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
                                        <h6 class="fw-bold mb-1">MENUNGGU VERIFIKASI</h6>
                                        <p class="small mb-0">Bukti pembayaran Anda (<code>{{ $latestPayment->payment_number }}</code>) telah diterima dan sedang diperiksa oleh Manager/Kasir. Status akan diperbarui setelah diverifikasi.</p>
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
                                        {{ $latestPayment->rejection_reason ?? $latestPayment->notes ?? 'Bukti pembayaran belum sesuai. Silakan unggah ulang bukti pembayaran yang valid.' }}
                                    </p>
                                    <small class="text-muted">Anda dapat langsung mengunggah ulang bukti pembayaran pada formulir di bawah ini tanpa membuat pesanan baru.</small>
                                </div>
                            @endif

                            <!-- Active QRIS Display -->
                            <div class="text-center mb-4">
                                <h6 class="fw-bold text-dark mb-2">{{ $qrisTitle }}</h6>
                                @if($isQrisAvailable && $qrisDisplayUrl)
                                    <div class="d-inline-block p-3 bg-white border rounded-3 shadow-sm">
                                        <img src="{{ $qrisDisplayUrl }}" alt="{{ $qrisTitle }}" class="img-fluid rounded" style="max-height: 360px; object-fit: contain;">
                                    </div>
                                @else
                                    <div class="alert alert-warning text-center small mb-0">
                                        <i class="fa fa-exclamation-triangle me-1"></i>
                                        QRIS pembayaran sedang dinonaktifkan atau belum tersedia. Silakan hubungi admin CV. Kedai Agung sebelum melakukan transfer.
                                    </div>
                                @endif
                            </div>

                            <!-- 5 Grab-Style Instructions -->
                            <div class="bg-light rounded-3 p-4 border mb-4">
                                <h6 class="fw-bold mb-3"><i class="fa fa-list-ol text-primary me-2"></i>Petunjuk Pembayaran QRIS</h6>
                                <ol class="mb-0 ps-3 small" style="line-height: 1.8;">
                                    <li>Buka aplikasi pembayaran yang mendukung QRIS.</li>
                                    <li>Scan gambar QRIS.</li>
                                    <li>Periksa nominal pembayaran (<strong>{{ $order->remainingPayment() > 0 ? $order->formatted_remaining : $order->formatted_total }}</strong>).</li>
                                    <li>Selesaikan pembayaran.</li>
                                    <li>Unggah bukti pembayaran pada website.</li>
                                </ol>
                            </div>

                            <!-- Upload Proof Form -->
                            <div class="p-4 border border-primary rounded-3 bg-white">
                                <h6 class="fw-bold mb-3"><i class="fa fa-upload text-primary me-2"></i>Unggah Bukti Pembayaran</h6>
                                <form action="{{ route('order.payment.submit', $order->order_number) }}" method="POST" enctype="multipart/form-data" id="qrisProofForm">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="proof_image" class="form-label fw-bold small">Screenshot / Foto Bukti Pembayaran QRIS <span class="text-danger">*</span></label>
                                        <input type="file" name="proof_image" id="proof_image" class="form-control @error('proof_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" required>
                                        <small class="text-muted">Format: JPG, JPEG, PNG, WEBP. Maksimal 3MB.</small>
                                        @error('proof_image')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3 d-none" id="proofPreviewBox">
                                        <img src="" alt="Preview Bukti Pembayaran" id="proofPreviewImg" class="img-fluid rounded border" style="max-height: 180px; object-fit: contain;">
                                    </div>

                                    <div class="mb-3">
                                        <label for="notes" class="form-label fw-bold small">Catatan Pembayaran (Opsional)</label>
                                        <input type="text" name="notes" id="notes" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: Pembayaran QRIS via GoPay/BCA Mobile">
                                    </div>

                                    <button type="submit" class="btn btn-primary w-100 py-3 fw-bold fs-6" id="submitProofBtn">
                                        <i class="fa fa-paper-plane me-2"></i> KIRIM BUKTI PEMBAYARAN
                                    </button>
                                </form>
                            </div>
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

    document.getElementById('proof_image')?.addEventListener('change', function (e) {
        const file = e.target.files && e.target.files[0];
        const box = document.getElementById('proofPreviewBox');
        const img = document.getElementById('proofPreviewImg');
        if (!file || !box || !img) {
            box?.classList.add('d-none');
            return;
        }
        const reader = new FileReader();
        reader.onload = function (evt) {
            img.src = evt.target.result;
            box.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    });
</script>
@endpush
