@extends('layouts.admin')

@section('title', 'Manajemen Pembayaran')
@section('page_title', 'Kelola Pembayaran Pesanan')

@section('content')
<!-- PENGATURAN QRIS (Hanya Manager yang dapat mengubah; Kasir hanya melihat) -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 border-bottom pb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa fa-qrcode text-primary me-2"></i>PENGATURAN QRIS</h5>
            <small class="text-muted">Sumber tunggal QRIS pembayaran pelanggan CV. Kedai Agung</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($qrisSetting && $qrisSetting->is_active)
                <span class="badge bg-success px-3 py-2"><i class="fa fa-check-circle me-1"></i> QRIS Aktif</span>
            @elseif($qrisSetting)
                <span class="badge bg-secondary px-3 py-2"><i class="fa fa-pause-circle me-1"></i> QRIS Nonaktif</span>
            @else
                <span class="badge bg-warning text-dark px-3 py-2">Belum Diatur</span>
            @endif

            @if(Auth::user()->isOwner() && $qrisSetting)
                <form action="{{ route('admin.payments.qris.toggle') }}" method="POST" class="m-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm {{ $qrisSetting->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                        <i class="fa {{ $qrisSetting->is_active ? 'fa-power-off' : 'fa-play' }} me-1"></i>
                        {{ $qrisSetting->is_active ? 'Nonaktifkan QRIS' : 'Aktifkan QRIS' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-4 align-items-center">
        <div class="col-md-4 text-center">
            <div class="p-3 bg-light border rounded-3">
                @if($qrisSetting && $qrisSetting->image_url)
                    <img src="{{ $qrisSetting->image_url }}" alt="{{ $qrisSetting->title }}" class="img-fluid rounded shadow-sm mb-2" style="max-height: 240px; object-fit: contain;" id="currentQrisImage">
                    <div class="fw-bold small text-dark">{{ $qrisSetting->title }}</div>
                    <small class="text-muted d-block">
                        Terakhir diperbarui:
                        <strong>{{ $qrisSetting->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong>
                    </small>
                    @if($qrisSetting->updatedBy)
                        <small class="text-muted d-block">Oleh: {{ $qrisSetting->updatedBy->name }}</small>
                    @endif
                @else
                    <div class="py-4 text-muted">
                        <i class="fa fa-qrcode fa-4x mb-2 opacity-50"></i>
                        <p class="small mb-0">Belum ada gambar QRIS yang diunggah.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-md-8">
            @if(Auth::user()->isOwner())
                <form action="{{ route('admin.payments.qris.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Label / Nama QRIS</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $qrisSetting->title ?? 'QRIS Resmi CV. Kedai Agung') }}" placeholder="Contoh: QRIS Resmi CV. Kedai Agung">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Unggah / Ganti Gambar QRIS Baru <span class="text-danger">*</span></label>
                            <input type="file" name="qris_image" id="qrisImageInput" class="form-control @error('qris_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" required>
                            <small class="text-muted">Format JPG, PNG, WEBP. Maks 2MB.</small>
                            @error('qris_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 d-none" id="qrisPreviewBox">
                            <div class="p-3 border border-primary rounded-3 bg-light d-flex align-items-center gap-3">
                                <img src="" alt="Preview QRIS Baru" id="qrisPreviewImg" class="rounded border" style="width: 110px; height: 110px; object-fit: contain; background: #fff;">
                                <div>
                                    <span class="badge bg-primary mb-1">Preview Sebelum Disimpan</span>
                                    <div class="small text-muted">Pastikan gambar QRIS jelas dan dapat dipindai sebelum menekan tombol Simpan QRIS Baru.</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="qrisIsActive" value="1" checked>
                                <label class="form-check-label small fw-bold" for="qrisIsActive">Langsung aktifkan QRIS ini untuk transaksi baru</label>
                            </div>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa fa-save me-1"></i> Simpan QRIS Baru
                            </button>
                        </div>
                    </div>
                </form>
                <div class="alert alert-light border mt-3 mb-0 small text-muted">
                    <i class="fa fa-shield-alt text-primary me-1"></i>
                    QRIS baru langsung tampil pada halaman pembayaran pesanan baru pelanggan. Transaksi lama tetap menyimpan referensi QRIS saat pembayaran dibuat.
                </div>
            @else
                <div class="alert alert-info mb-0">
                    <h6 class="fw-bold mb-1"><i class="fa fa-info-circle me-1"></i> Informasi Akses Kasir</h6>
                    <p class="mb-0 small">
                        Pengaturan dan penggantian gambar QRIS hanya dapat dilakukan oleh <strong>Manager</strong>.
                        Sebagai Kasir, Anda dapat melihat status QRIS aktif di samping dan memverifikasi bukti pembayaran pelanggan pada tabel transaksi di bawah ini.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- PENGATURAN REKENING BANK & CASH / COD -->
<div class="row g-4 mb-4">
    <!-- Daftar Rekening Bank -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 border-bottom pb-2">
                <div>
                    <h5 class="fw-bold mb-0"><i class="fa fa-university text-primary me-2"></i>Pengaturan Rekening Bank (Transfer)</h5>
                    <small class="text-muted">Kelola daftar rekening bank aktif yang tampil pada halaman pembayaran pelanggan</small>
                </div>
                <span class="badge bg-primary">{{ $bankAccounts->where('is_active', true)->count() }} Rekening Aktif</span>
            </div>

            @if(Auth::user()->isOwner())
                <form action="{{ route('admin.payments.banks.store') }}" method="POST" class="row g-2 mb-3 bg-light p-3 rounded border">
                    @csrf
                    <div class="col-md-3">
                        <input type="text" name="bank_name" class="form-control form-control-sm" placeholder="Nama Bank (cth: BCA)" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="account_number" class="form-control form-control-sm" placeholder="Nomor Rekening" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="account_holder" class="form-control form-control-sm" value="CV. Kedai Agung" placeholder="Atas Nama" required>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary btn-sm fw-bold">
                            <i class="fa fa-plus me-1"></i> Tambah
                        </button>
                    </div>
                </form>
            @endif

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bank</th>
                            <th>Nomor Rekening</th>
                            <th>Atas Nama</th>
                            <th>Status</th>
                            @if(Auth::user()->isOwner())
                                <th class="text-center" style="width: 170px;">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bankAccounts as $bank)
                            <tr>
                                <td><strong>{{ $bank->bank_name }}</strong></td>
                                <td><code>{{ $bank->account_number }}</code></td>
                                <td>{{ $bank->account_holder }}</td>
                                <td>
                                    @if($bank->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                @if(Auth::user()->isOwner())
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editBankModal{{ $bank->id }}" title="Ubah Rekening">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <form action="{{ route('admin.payments.banks.toggle', $bank->id) }}" method="POST" class="m-0">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $bank->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} py-0 px-2" title="{{ $bank->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                    <i class="fa {{ $bank->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.payments.banks.destroy', $bank->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus rekening {{ $bank->bank_name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus Rekening">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>

                                        <div class="modal fade" id="editBankModal{{ $bank->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered text-start">
                                                <div class="modal-content">
                                                    <form action="{{ route('admin.payments.banks.update', $bank->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold">Ubah Rekening Bank</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-bold">Nama Bank</label>
                                                                <input type="text" name="bank_name" class="form-control" value="{{ $bank->bank_name }}" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-bold">Nomor Rekening</label>
                                                                <input type="text" name="account_number" class="form-control" value="{{ $bank->account_number }}" required>
                                                            </div>
                                                            <div class="mb-0">
                                                                <label class="form-label small fw-bold">Atas Nama</label>
                                                                <input type="text" name="account_holder" class="form-control" value="{{ $bank->account_holder }}" required>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ Auth::user()->isOwner() ? 5 : 4 }}" class="text-center py-3 text-muted small">Belum ada rekening bank terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Toggle Cash / COD -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h5 class="fw-bold mb-0"><i class="fa fa-money-bill-wave text-success me-2"></i>Cash / COD</h5>
                    @if($isCashEnabled)
                        <span class="badge bg-success">Aktif</span>
                    @else
                        <span class="badge bg-secondary">Nonaktif</span>
                    @endif
                </div>
                <p class="small text-muted mb-3">
                    Jika diaktifkan, pelanggan dapat memilih metode <strong>Cash / COD</strong> (bayar tunai langsung saat pesanan diantar atau diambil di Kedai) tanpa wajib mengunggah bukti transfer.
                </p>
            </div>

            @if(Auth::user()->isOwner())
                <form action="{{ route('admin.payments.cash.toggle') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn w-100 {{ $isCashEnabled ? 'btn-outline-danger' : 'btn-success' }}">
                        <i class="fa {{ $isCashEnabled ? 'fa-power-off' : 'fa-play' }} me-1"></i>
                        {{ $isCashEnabled ? 'Nonaktifkan Cash / COD' : 'Aktifkan Cash / COD' }}
                    </button>
                </form>
            @else
                <div class="alert alert-light border small mb-0">Pengaturan Cash / COD dikelola oleh Pemilik.</div>
            @endif
        </div>
    </div>
</div>

<!-- Daftar Transaksi Pembayaran -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1">Daftar Transaksi Pembayaran</h5>
            <small class="text-muted">Konfirmasi bukti transfer / QRIS dari pelanggan dan pantau pembayaran terverifikasi / menunggu</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(($waitingPaymentCount ?? 0) > 0)
                <span class="badge bg-secondary fs-6 px-3 py-2">
                    {{ $waitingPaymentCount }} Menunggu Pembayaran
                </span>
            @endif
            @if($pendingCount > 0)
                <span class="badge bg-danger fs-6 px-3 py-2">
                    <i class="fa fa-bell me-1"></i> {{ $pendingCount }} Menunggu Verifikasi
                </span>
            @endif
        </div>
    </div>

    <!-- Filter Form -->
    <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 border-top pt-3">
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status Verifikasi</option>
                <option value="menunggu_pembayaran" {{ request('status') == 'menunggu_pembayaran' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                <option value="menunggu_konfirmasi" {{ request('status') == 'menunggu_konfirmasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="diterima" {{ request('status') == 'diterima' ? 'selected' : '' }}>Terverifikasi (Sah)</option>
                <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">Semua Metode Pembayaran</option>
                <option value="qris" {{ request('payment_method') == 'qris' ? 'selected' : '' }}>QRIS</option>
                <option value="transfer" {{ request('payment_method') == 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Cash / Tunai</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" title="Dari Tanggal">
            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" title="Sampai Tanggal">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pembayaran</th>
                    <th>No. Pesanan</th>
                    <th>Nominal</th>
                    <th>Metode & Tipe</th>
                    <th>Tanggal Bayar</th>
                    <th>Bukti</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $pay)
                    <tr>
                        <td>
                            <strong class="text-primary">{{ $pay->payment_number }}</strong>
                        </td>
                        <td>
                            <a href="{{ route('admin.orders.show', $pay->order_id) }}" class="fw-bold text-decoration-none">
                                {{ $pay->order->order_number ?? '-' }}
                            </a>
                            <small class="d-block text-muted">{{ $pay->order->customer_name ?? '-' }}</small>
                        </td>
                        <td>
                            <strong class="text-success fs-6">{{ $pay->formatted_amount }}</strong>
                        </td>
                        <td>
                            <span class="badge bg-secondary text-uppercase">{{ $pay->payment_method }}</span>
                            <span class="badge bg-light text-dark border text-uppercase">{{ $pay->payment_type }}</span>
                        </td>
                        <td>
                            {{ $pay->payment_date->format('d/m/Y H:i') }}
                        </td>
                        <td>
                            @if($pay->proof_url)
                                <a href="{{ $pay->proof_url }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                    <i class="fa fa-image me-1"></i> Lihat Foto
                                </a>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td>{!! $pay->status_badge !!}</td>
                        <td class="text-center">
                            <a href="{{ route('admin.payments.show', $pay->id) }}" class="btn btn-sm btn-primary">
                                <i class="fa fa-check-circle me-1"></i> Verifikasi
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa fa-file-invoice-dollar fa-3x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">Tidak ada data transaksi pembayaran yang sesuai filter.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $payments->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('qrisImageInput')?.addEventListener('change', function (e) {
        const file = e.target.files && e.target.files[0];
        const box = document.getElementById('qrisPreviewBox');
        const img = document.getElementById('qrisPreviewImg');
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
