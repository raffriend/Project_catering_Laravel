@extends('layouts.admin')

@section('title', 'Detail Pesanan ' . $order->order_number)
@section('page_title', 'Rincian Pesanan: ' . $order->order_number)

@section('content')
<div class="row g-4">
    <!-- Left Column: Order Items & Customer -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fa fa-receipt text-primary me-2"></i>Item Pesanan Katering</h5>
                <div class="d-flex flex-wrap gap-2">
                    {!! $order->service_type_badge !!}
                    {!! $order->serving_type_badge ?: $order->order_type_badge !!}
                </div>
            </div>

            @if($order->catering_service_type || $order->serving_type)
                <div class="alert alert-light border small mb-3">
                    <div class="row g-2">
                        @if($order->catering_service_type)
                            <div class="col-md-6"><strong>Jenis Katering:</strong> {{ $order->service_type_label }}</div>
                        @endif
                        @if($order->serving_type)
                            <div class="col-md-6"><strong>Jenis Penyajian:</strong> {{ $order->serving_type_label }}</div>
                        @endif
                        @if($order->lauk_count)
                            <div class="col-md-6"><strong>Jumlah Lauk:</strong> {{ $order->lauk_count }} Lauk</div>
                        @endif
                        @if($order->serving_type === \App\Models\Order::SERVING_PRASMANAN)
                            <div class="col-md-6"><strong>Tambahan Minuman:</strong> {{ $order->include_drink ? 'Ya (+ Minuman Prasmanan)' : 'Tidak' }}</div>
                        @endif
                        @if($order->institution_name)
                            <div class="col-md-6"><strong>Instansi:</strong> {{ $order->institution_name }}</div>
                        @endif
                        @if($order->pic_name)
                            <div class="col-md-6"><strong>Penanggung Jawab (PIC):</strong> {{ $order->pic_name }}</div>
                        @endif
                        @if($order->subscription_period)
                            <div class="col-md-6"><strong>Periode Langganan:</strong> {{ $order->subscription_period }}</div>
                        @endif
                        @if($order->schedule_info)
                            <div class="col-md-6"><strong>Jadwal Katering:</strong> {{ $order->schedule_info }}</div>
                        @endif
                        @if($order->event_type)
                            <div class="col-md-6"><strong>Jenis Acara:</strong> {{ $order->event_type }}</div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Menu / Paket</th>
                            <th class="text-center" style="width: 120px;">Harga Satuan</th>
                            <th class="text-center" style="width: 80px;">Qty</th>
                            <th class="text-end" style="width: 140px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <strong class="d-block">{{ $item->item_name }}</strong>
                                    @if($item->variant)
                                        <span class="badge bg-info text-dark mb-1">Variasi: {{ $item->variant }}</span>
                                    @endif
                                    @if($item->notes)
                                        <small class="text-muted d-block">{{ $item->notes }}</small>
                                    @endif
                                </td>
                                <td class="text-center">{{ $item->formatted_price }}</td>
                                <td class="text-center fw-bold">{{ $item->quantity }} Box</td>
                                <td class="text-end fw-bold">{{ $item->formatted_subtotal }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Subtotal:</th>
                            <td class="text-end fw-bold">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if($order->discount_amount > 0)
                            <tr>
                                <th colspan="3" class="text-end text-success">Potongan Diskon Promo:</th>
                                <td class="text-end text-success fw-bold">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr class="table-active">
                            <th colspan="3" class="text-end fs-5">Total Pembayaran:</th>
                            <td class="text-end fw-bold text-primary fs-5">{{ $order->formatted_total }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($order->bonus_info)
                <div class="alert alert-warning border border-warning mt-3 mb-0">
                    <i class="fa fa-gift text-danger me-2"></i> <strong>Bonus Otomatis:</strong> {{ $order->bonus_info }}
                </div>
            @endif

            @if($order->notes)
                <div class="p-3 bg-light rounded mt-3">
                    <strong class="text-muted small d-block">Catatan Khusus Pemesan:</strong>
                    <p class="mb-0">{{ $order->notes }}</p>
                </div>
            @endif
        </div>

        <!-- Payments Log in Order -->
        <div class="card border-0 shadow-sm rounded-3 p-4">
            <h5 class="fw-bold mb-3"><i class="fa fa-money-check-alt text-primary me-2"></i>Catatan Pembayaran Terkait</h5>
            @if($order->payments->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Metode</th>
                                <th>Tipe</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Verifikator</th>
                                <th class="text-center">Bukti</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->payments as $pay)
                                <tr>
                                    <td><code>{{ $pay->payment_number }}</code></td>
                                    <td><span class="badge bg-secondary text-uppercase">{{ $pay->payment_method }}</span></td>
                                    <td><span class="badge bg-light text-dark border text-uppercase">{{ $pay->payment_type }}</span></td>
                                    <td class="fw-bold text-success">{{ $pay->formatted_amount }}</td>
                                    <td>{!! $pay->status_badge !!}</td>
                                    <td><small class="text-muted">{{ $pay->verifier->name ?? 'Belum' }}</small></td>
                                    <td class="text-center">
                                        @if($pay->proof_url)
                                            <a href="{{ $pay->proof_url }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                                <i class="fa fa-image"></i>
                                            </a>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0 small">Belum ada bukti pembayaran yang diunggah.</p>
            @endif
        </div>
    </div>

    <!-- Right Column: Status Update & Customer Info -->
    <div class="col-lg-4">
        <!-- Status Update Box -->
        <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fa fa-tasks text-primary me-2"></i>Status Pesanan</h5>
                <a href="{{ route('admin.orders.edit', $order->id) }}" class="btn btn-warning btn-sm text-dark fw-bold">
                    <i class="fa fa-edit me-1"></i> Ubah Pesanan
                </a>
            </div>
            <form action="{{ route('admin.orders.status', $order->id) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label class="form-label fw-bold small">Status Pesanan:</label>
                    <select name="status" class="form-select">
                        <option value="{{ $order->status }}" selected>{{ $order->status_label }} (Saat Ini)</option>
                        @foreach($allowedNextStatuses as $nextStatus)
                            <option value="{{ $nextStatus }}">{{ \App\Models\Order::STATUS_LABELS[$nextStatus] ?? $nextStatus }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Catatan Perubahan Status (Opsional):</label>
                    <input type="text" name="status_note" class="form-control form-control-sm" placeholder="Contoh: Pesanan dikonfirmasi kasir">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold small">Status Pembayaran:</label>
                    <select name="payment_status" class="form-select">
                        <option value="belum_bayar" {{ $order->payment_status == 'belum_bayar' ? 'selected' : '' }}>Belum Bayar</option>
                        <option value="dp" {{ $order->payment_status == 'dp' ? 'selected' : '' }}>DP (Uang Muka)</option>
                        <option value="lunas" {{ $order->payment_status == 'lunas' ? 'selected' : '' }}>Lunas</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 mb-2">
                    <i class="fa fa-save me-1"></i> Simpan Perubahan Status
                </button>
            </form>
            <a href="{{ route('admin.orders.edit', $order->id) }}" class="btn btn-outline-warning w-100 py-2 text-dark">
                <i class="fa fa-pencil-alt me-1"></i> Koreksi Menu / Porsi / Alamat
            </a>
        </div>

        @if($order->cancellation_status)
            <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0"><i class="fa fa-ban text-danger me-2"></i>Pengajuan Pembatalan</h6>
                    {!! $order->cancellation_status_badge !!}
                </div>
                <p class="small mb-2"><strong>Alasan Pelanggan:</strong> {{ $order->cancellation_reason }}</p>
                @if($order->cancellation_status === 'pending')
                    <form action="{{ route('admin.orders.cancellation.review', $order->id) }}" method="POST">
                        @csrf
                        <input type="text" name="review_note" class="form-control form-control-sm mb-2" placeholder="Catatan persetujuan / penolakan (opsional)">
                        <div class="d-flex gap-2">
                            <button type="submit" name="decision" value="approve" class="btn btn-danger btn-sm flex-fill">Setujui Batal</button>
                            <button type="submit" name="decision" value="reject" class="btn btn-outline-secondary btn-sm flex-fill">Tolak Pengajuan</button>
                        </div>
                    </form>
                @elseif($order->cancellation_review_note)
                    <small class="text-muted d-block">Catatan: {{ $order->cancellation_review_note }}</small>
                @endif
            </div>
        @endif

        <!-- Customer & Delivery Info Card -->
        <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
            <h5 class="fw-bold mb-3"><i class="fa fa-user text-primary me-2"></i>Data Pemesan & Alamat</h5>
            <div class="mb-3">
                <small class="text-muted d-block">Nama Pemesan:</small>
                <strong class="fs-6">{{ $order->customer_name }}</strong>
            </div>
            <div class="mb-3">
                <small class="text-muted d-block">Nomor Telepon / WhatsApp:</small>
                <strong class="text-primary"><i class="fa fa-phone me-1"></i>{{ $order->customer_phone }}</strong>
                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $order->customer_phone)) }}" target="_blank" class="btn btn-sm btn-success d-block mt-2">
                    <i class="fab fa-whatsapp me-1"></i> Hubungi via WhatsApp
                </a>
            </div>
            <div class="mb-3">
                <small class="text-muted d-block">Metode Penyerahan &amp; Alamat:</small>
                <div class="mb-1">{!! $order->delivery_method_badge !!}</div>
                <p class="mb-0">{{ $order->delivery_address_display }}</p>
            </div>
            <div class="mb-3">
                <small class="text-muted d-block">Jadwal Kirim:</small>
                <strong class="text-danger d-block">{{ $order->delivery_date ? $order->delivery_date->format('l, d F Y') : '-' }}</strong>
                <span>{{ $order->delivery_time ? 'Pukul ' . date('H:i', strtotime($order->delivery_time)) . ' WIB' : '-' }}</span>
            </div>

            @if($order->statusHistories && $order->statusHistories->count() > 0)
                <div class="mb-3 border-top pt-3">
                    <small class="text-muted d-block fw-bold mb-2">Riwayat Perubahan Status:</small>
                    <ul class="list-unstyled small mb-0">
                        @foreach($order->statusHistories as $hist)
                            <li class="mb-2">
                                <div>
                                    <strong>{{ \App\Models\Order::STATUS_LABELS[$hist->new_status] ?? $hist->new_status }}</strong>
                                    <span class="text-muted">({{ optional($hist->changed_at_display)->format('d/m H:i') ?? '-' }})</span>
                                </div>
                                <small class="text-muted">
                                    Oleh: {{ $hist->changedBy->name ?? 'Sistem' }}
                                    @if($hist->note_display)
                                        — {{ $hist->note_display }}
                                    @endif
                                </small>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <hr>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank" class="btn btn-outline-secondary w-100 btn-sm">
                    <i class="fa fa-print me-1"></i> Cetak Invoice
                </a>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-secondary w-100 btn-sm">
                    Kembali
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

