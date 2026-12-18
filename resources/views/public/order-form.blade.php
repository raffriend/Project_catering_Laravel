@extends('layouts.public')

@section('title', 'Form Pemesanan Katering')

@section('hero')
<div class="container-xxl py-5 bg-dark hero-header mb-5">
    <div class="container text-center my-5 pt-5 pb-4">
        <h1 class="display-3 text-white mb-3 animated slideInDown">Pemesanan Katering</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb justify-content-center text-uppercase">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                <li class="breadcrumb-item"><a href="{{ route('catering') }}">Katering</a></li>
                <li class="breadcrumb-item text-white active" aria-current="page">Formulir Pesanan</li>
            </ol>
        </nav>
    </div>
</div>
@endsection

@section('content')
<div class="container-xxl py-5">
    <div class="container">
        <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
            <h5 class="section-title ff-secondary text-center text-primary fw-normal">Formulir Pemesanan</h5>
            <h1 class="mb-5">Pesan Katering CV. Kedai Agung</h1>
        </div>

        <div class="row g-5">
            <!-- Left Column: Order Form -->
            <div class="col-lg-8">
                <div class="bg-dark p-4 p-sm-5 rounded-3 shadow">
                    <form action="{{ route('order.submit') }}" method="POST" id="cateringOrderForm">
                        @csrf
                        <h4 class="text-white mb-3"><i class="fa fa-concierge-bell text-primary me-2"></i>1. Pilih Jenis Layanan Katering</h4>
                        @php
                            $activeService = old('catering_service_type', $selectedServiceType ?? 'household');
                        @endphp
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="catering_service_type" id="service_household" value="household" {{ $activeService === 'household' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-light w-100 h-100 text-start p-3 rounded-3" for="service_household">
                                    <div class="fw-bold text-primary mb-1"><i class="fa fa-home me-1"></i> Rumah Tangga</div>
                                    <small class="text-muted d-block">Langganan makan harian keluarga sesuai jumlah orang &amp; periode.</small>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="catering_service_type" id="service_institution" value="institution" {{ $activeService === 'institution' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-light w-100 h-100 text-start p-3 rounded-3" for="service_institution">
                                    <div class="fw-bold text-primary mb-1"><i class="fa fa-building me-1"></i> Instansi</div>
                                    <small class="text-muted d-block">Katering rutin hari kerja untuk kantor, sekolah, atau dinas.</small>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="catering_service_type" id="service_event" value="event" {{ $activeService === 'event' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-light w-100 h-100 text-start p-3 rounded-3" for="service_event">
                                    <div class="fw-bold text-primary mb-1"><i class="fa fa-calendar-check me-1"></i> Acara</div>
                                    <small class="text-muted d-block">Nasi kotak / prasmanan untuk rapat, syukuran, seminar, &amp; pesta.</small>
                                </label>
                            </div>
                            @error('catering_service_type')
                                <div class="col-12"><small class="text-danger">{{ $message }}</small></div>
                            @enderror
                        </div>

                        <hr class="border-secondary my-4">

                        <h4 class="text-white mb-4"><i class="fa fa-user-edit text-primary me-2"></i>2. Data Pemesan &amp; Kebutuhan</h4>
                        <div class="row g-3 mb-4">
                            <!-- Field Khusus Instansi -->
                            <div class="col-md-6 service-field service-institution" style="display: none;">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('institution_name') is-invalid @enderror" id="institution_name" name="institution_name" value="{{ old('institution_name') }}" placeholder="Nama Instansi">
                                    <label for="institution_name">Nama Instansi / Kantor <span class="text-danger">*</span></label>
                                    @error('institution_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6 service-field service-institution" style="display: none;">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('pic_name') is-invalid @enderror" id="pic_name" name="pic_name" value="{{ old('pic_name', Auth::check() ? Auth::user()->name : '') }}" placeholder="Nama Penanggung Jawab">
                                    <label for="pic_name">Nama Penanggung Jawab (PIC) <span class="text-danger">*</span></label>
                                    @error('pic_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Field Khusus Rumah Tangga -->
                            <div class="col-12 service-field service-household">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('subscription_period') is-invalid @enderror" id="subscription_period" name="subscription_period" value="{{ old('subscription_period', '1 Bulan') }}" placeholder="Contoh: 1 Bulan">
                                    <label for="subscription_period">Periode Langganan (Misal: 1 Bulan / 2 Minggu) <span class="text-danger">*</span></label>
                                    @error('subscription_period')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Field Khusus Jadwal Instansi -->
                            <div class="col-12 service-field service-institution" style="display: none;">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('schedule_info') is-invalid @enderror" id="schedule_info" name="schedule_info" value="{{ old('schedule_info', 'Senin - Jumat (Hari Kerja)') }}" placeholder="Contoh: Senin - Jumat">
                                    <label for="schedule_info">Informasi Jadwal Katering (Misal: Senin–Jumat, Makan Siang) <span class="text-danger">*</span></label>
                                    @error('schedule_info')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Field Khusus Acara -->
                            <div class="col-12 service-field service-event" style="display: none;">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('event_type') is-invalid @enderror" id="event_type" name="event_type" value="{{ old('event_type') }}" placeholder="Contoh: Rapat Kantor / Syukuran">
                                    <label for="event_type">Jenis Acara (Misal: Rapat, Seminar, Syukuran, Pernikahan) <span class="text-danger">*</span></label>
                                    @error('event_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('customer_name') is-invalid @enderror" id="customer_name" name="customer_name" value="{{ old('customer_name', Auth::check() ? Auth::user()->name : '') }}" placeholder="Nama Lengkap" required>
                                    <label for="customer_name">Nama Lengkap Pemesan <span class="text-danger">*</span></label>
                                    @error('customer_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('customer_phone') is-invalid @enderror" id="customer_phone" name="customer_phone" value="{{ old('customer_phone', Auth::check() ? Auth::user()->phone : '') }}" placeholder="08xxxxxxxxxx" required>
                                    <label for="customer_phone">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                                    @error('customer_phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="customer_email" name="customer_email" value="{{ old('customer_email', Auth::check() ? Auth::user()->email : '') }}" placeholder="Email (opsional)">
                                    <label for="customer_email">Alamat Email (Opsional)</label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label text-white fw-bold mb-2">Metode Penyerahan <span class="text-danger">*</span></label>
                                @php
                                    $activeDeliveryMethod = old('metode_penyerahan', \App\Models\Order::DELIVERY_ANTAR);
                                @endphp
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <input type="radio" class="btn-check" name="metode_penyerahan" id="method_antar" value="antar" {{ $activeDeliveryMethod === 'antar' ? 'checked' : '' }} autocomplete="off">
                                        <label class="btn btn-outline-light w-100 text-start p-3 rounded-3" for="method_antar">
                                            <div class="fw-bold text-primary"><i class="fa fa-truck me-1"></i> Antar ke Alamat</div>
                                            <small class="text-muted d-block">Pesanan diantar kurir ke alamat tujuan Anda.</small>
                                        </label>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="radio" class="btn-check" name="metode_penyerahan" id="method_ambil" value="ambil" {{ $activeDeliveryMethod === 'ambil' ? 'checked' : '' }} autocomplete="off">
                                        <label class="btn btn-outline-light w-100 text-start p-3 rounded-3" for="method_ambil">
                                            <div class="fw-bold text-success"><i class="fa fa-store me-1"></i> Ambil Sendiri di Kedai</div>
                                            <small class="text-muted d-block">Diambil langsung di CV. Kedai Agung (alamat opsional).</small>
                                        </label>
                                    </div>
                                </div>
                                @error('metode_penyerahan')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="col-12" id="pickup_info_box" style="display: none;">
                                <div class="alert alert-info border-0 mb-0 small">
                                    <i class="fa fa-store me-1"></i> <strong>Pengambilan Mandiri:</strong> Pesanan dapat diambil langsung di <strong>CV. Kedai Agung (Jl. Raya Kedai Agung No. 45)</strong> sesuai tanggal &amp; jam yang dipilih.
                                </div>
                            </div>

                            <div class="col-12" id="delivery_address_group">
                                <div class="form-floating">
                                    <textarea class="form-control @error('delivery_address') is-invalid @enderror" placeholder="Alamat Pengiriman Lengkap" id="delivery_address" name="delivery_address" style="height: 100px" required>{{ old('delivery_address', Auth::check() ? Auth::user()->address : '') }}</textarea>
                                    <label for="delivery_address">Alamat Pengiriman (Nama Gedung / Jalan / No. Rumah) <span class="text-danger">*</span></label>
                                    @error('delivery_address')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="date" class="form-control @error('delivery_date') is-invalid @enderror" id="delivery_date" name="delivery_date" value="{{ old('delivery_date', date('Y-m-d', strtotime('+1 day'))) }}" min="{{ date('Y-m-d') }}" required>
                                    <label for="delivery_date" id="delivery_date_label">Tanggal Mulai / Kebutuhan <span class="text-danger">*</span></label>
                                    @error('delivery_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="time" class="form-control @error('delivery_time') is-invalid @enderror" id="delivery_time" name="delivery_time" value="{{ old('delivery_time', '11:00') }}" required>
                                    <label for="delivery_time" id="delivery_time_label">Waktu Penyerahan (Mulai 07.30) <span class="text-danger">*</span></label>
                                    @error('delivery_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <hr class="border-secondary my-4">

                        <h4 class="text-white mb-4"><i class="fa fa-utensils text-primary me-2"></i>3. Pilihan Menu &amp; Paket Katering</h4>

                        <!-- Mode Pemilihan: Katering Prasmanan vs Katering Nasi Kotak -->
                        @php
                            $activeOrderType = old('order_type', $selectedOrderType ?? 'catering_paket');
                        @endphp
                        <div class="mb-4">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="order_type" id="type_paket" value="catering_paket" {{ $activeOrderType === 'catering_paket' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-primary py-3 fw-bold" for="type_paket">
                                    <i class="fa fa-concierge-bell me-2"></i> Katering Prasmanan (Min. 100 Porsi)
                                </label>

                                <input type="radio" class="btn-check" name="order_type" id="type_custom" value="catering_custom" {{ $activeOrderType === 'catering_custom' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-primary py-3 fw-bold" for="type_custom">
                                    <i class="fa fa-box me-2"></i> Katering Nasi Kotak &amp; Menu
                                </label>
                            </div>
                        </div>

                        <!-- SECTION: PAKET KATERING PRASMANAN -->
                        <div id="section_paket" style="{{ $activeOrderType === 'catering_paket' ? '' : 'display: none;' }}">
                            <div class="alert alert-warning border-0 small mb-3">
                                <i class="fa fa-info-circle me-1"></i> <strong>Ketentuan Prasmanan:</strong> Minimal pemesanan katering prasmanan adalah <strong>100 porsi</strong>. Total harga = jumlah porsi × harga per porsi.
                            </div>
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <div class="form-floating">
                                        <select class="form-select @error('package_id') is-invalid @enderror" id="package_id" name="package_id">
                                            <option value="" data-price="0" data-min="100">-- Pilih Paket Katering Prasmanan --</option>
                                            @foreach($packages as $pkg)
                                                <option value="{{ $pkg->id }}" data-price="{{ $pkg->price_per_package }}" data-min="{{ $pkg->min_order }}" {{ (old('package_id') == $pkg->id || $selectedPackageId == $pkg->id) ? 'selected' : '' }}>
                                                    {{ $pkg->name }} - Rp {{ number_format($pkg->price_per_package, 0, ',', '.') }}/porsi (Min {{ $pkg->min_order }} porsi)
                                                </option>
                                            @endforeach
                                        </select>
                                        <label for="package_id">Paket Prasmanan Pilihan</label>
                                        @error('package_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <div class="form-floating">
                                        <input type="number" class="form-control @error('package_quantity') is-invalid @enderror" id="package_quantity" name="package_quantity" value="{{ old('package_quantity', 100) }}" min="100" placeholder="Porsi">
                                        <label for="package_quantity">Jumlah Porsi (<span id="packageMinLabel">Min. 100</span>)</label>
                                        @error('package_quantity')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION: NASI KOTAK & CUSTOM MENU (TANPA MINIMAL 100 PORSI) -->
                        <div id="section_custom" style="{{ $activeOrderType === 'catering_custom' ? '' : 'display: none;' }}">
                            <div class="alert alert-info border-0 small mb-3">
                                <i class="fa fa-check-circle me-1"></i> <strong>Katering Nasi Kotak:</strong> Tidak ada minimal 100 porsi. Silakan tentukan jumlah porsi dan pilih variasi lauk jika tersedia.
                            </div>
                            <div class="bg-dark border border-secondary p-3 rounded" style="max-height: 430px; overflow-y: auto;">
                                @foreach($menus as $menu)
                                    @php
                                        $defaultQty = old("menu_quantities.{$menu->id}", ($selectedMenuId == $menu->id ? 1 : 0));
                                        $oldVariant = old("menu_variants.{$menu->id}");
                                    @endphp
                                    <div class="py-3 border-bottom border-secondary">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-5 d-flex align-items-center gap-2 text-white">
                                                <img src="{{ asset($menu->image ?? 'img/placeholders/menus/nasi-ayam.svg') }}" alt="{{ $menu->name }}" class="rounded flex-shrink-0" style="width: 48px; height: 48px; object-fit: cover;">
                                                <div>
                                                    <strong class="d-block">{{ $menu->name }}</strong>
                                                    <small class="text-primary fw-bold">{{ $menu->formatted_price }}</small>
                                                    @if($menu->category)
                                                        <span class="badge bg-secondary ms-1" style="font-size: 0.65rem;">{{ $menu->category->name }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                @if($menu->hasVariants())
                                                    <select name="menu_variants[{{ $menu->id }}]" class="form-select form-select-sm menu-variant-select @error("menu_variants.{$menu->id}") is-invalid @enderror" data-menu-id="{{ $menu->id }}">
                                                        <option value="">-- Pilih Variasi Lauk --</option>
                                                        @foreach($menu->variant_list as $variant)
                                                            <option value="{{ $variant }}" {{ $oldVariant === $variant ? 'selected' : '' }}>{{ $variant }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error("menu_variants.{$menu->id}")
                                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                                    @enderror
                                                @else
                                                    <small class="text-muted fst-italic">Sesuai standar menu</small>
                                                @endif
                                            </div>
                                            <div class="col-md-3">
                                                <input type="hidden" name="menu_ids[]" value="{{ $menu->id }}">
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="menu_quantities[{{ $menu->id }}]" class="form-control custom-menu-qty" data-menu-id="{{ $menu->id }}" data-price="{{ $menu->price }}" min="0" value="{{ $defaultQty }}" placeholder="0">
                                                    <span class="input-group-text">box</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-4">
                            <div class="form-floating">
                                <textarea class="form-control" placeholder="Catatan khusus pemesanan" id="notes" name="notes" style="height: 90px">{{ old('notes') }}</textarea>
                                <label for="notes">Catatan Khusus (Misal: request pedas sedang, jam tiba sebelum zuhur, dll)</label>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button class="btn btn-primary w-100 py-3 fs-5 fw-bold" type="submit" id="submitOrderBtn">
                                <i class="fa fa-check-circle me-2"></i> Konfirmasi Pesanan &amp; Lanjut ke Pembayaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Real-time Order Summary Card -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 p-4 sticky-top" style="top: 100px;">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">
                        <i class="fa fa-calculator text-primary me-2"></i>Ringkasan Perhitungan
                    </h5>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Porsi:</span>
                        <strong id="displayTotalQty">0 Porsi</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal:</span>
                        <strong id="displaySubtotal">Rp 0</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2" id="rowDiscount" style="display: none !important;">
                        <span class="text-success">Diskon Promo:</span>
                        <strong class="text-success" id="displayDiscount">- Rp 0</strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fs-5 fw-bold text-dark">Estimasi Total:</span>
                        <h4 class="text-primary fw-bold mb-0" id="displayFinalTotal">Rp 0</h4>
                    </div>

                    <!-- Auto-bonus Alert Box -->
                    <div id="bonusAlertBox" class="alert alert-warning border border-warning p-3 rounded mb-3" style="display: none;">
                        <h6 class="fw-bold text-dark mb-1"><i class="fa fa-gift text-danger me-1"></i> Selamat! Anda Dapat Bonus:</h6>
                        <small class="text-dark fw-semibold" id="bonusAlertText">Gratis 1 Loyang Bolu Spesial Kedai Agung!</small>
                    </div>

                    <div class="alert alert-light border p-3 small mb-0">
                        <h6 class="fw-bold mb-1"><i class="fa fa-qrcode text-primary me-1"></i> Pembayaran QRIS Otomatis:</h6>
                        <p class="mb-0 text-muted">Setelah menekan tombol <strong>Konfirmasi Pesanan</strong>, Anda akan langsung diarahkan ke halaman pembayaran QRIS CV. Kedai Agung.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        function syncPackageMinOrder() {
            let selectedOption = $('#package_id option:selected');
            let minOrder = parseInt(selectedOption.data('min')) || 100;
            let qtyInput = $('#package_quantity');
            qtyInput.attr('min', minOrder);
            $('#packageMinLabel').text('Min. ' + minOrder);
            if ($('input[name="order_type"]:checked').val() === 'catering_paket') {
                let currentVal = parseInt(qtyInput.val()) || 0;
                if (currentVal < minOrder) {
                    qtyInput.val(minOrder);
                }
            }
        }

        function syncVariantRequired() {
            let isCustom = $('input[name="order_type"]:checked').val() === 'catering_custom';
            $('.custom-menu-qty').each(function() {
                let menuId = $(this).data('menu-id');
                let qty = parseInt($(this).val()) || 0;
                let select = $('.menu-variant-select[data-menu-id="' + menuId + '"]');
                if (select.length) {
                    select.prop('required', isCustom && qty > 0);
                }
            });
        }

        function calculateTotal() {
            let orderType = $('input[name="order_type"]:checked').val();
            let totalQty = 0;
            let subtotal = 0;

            if (orderType === 'catering_paket') {
                syncPackageMinOrder();
                let selectedOption = $('#package_id option:selected');
                let price = parseFloat(selectedOption.data('price')) || 0;
                let qty = parseInt($('#package_quantity').val()) || 0;
                totalQty = qty;
                subtotal = price * qty;
            } else {
                $('.custom-menu-qty').each(function() {
                    let qty = parseInt($(this).val()) || 0;
                    let price = parseFloat($(this).data('price')) || 0;
                    if (qty > 0) {
                        totalQty += qty;
                        subtotal += (price * qty);
                    }
                });
            }

            syncVariantRequired();

            $('#displayTotalQty').text(totalQty + ' Porsi');
            $('#displaySubtotal').text('Rp ' + subtotal.toLocaleString('id-ID'));
            $('#displayFinalTotal').text('Rp ' + subtotal.toLocaleString('id-ID'));

            if (totalQty >= 50) {
                $('#bonusAlertBox').slideDown();
                $('#bonusAlertText').text('Gratis 1 Loyang Bolu Panggang Spesial (Pesan ' + totalQty + ' Porsi)!');
            } else {
                $('#bonusAlertBox').slideUp();
            }
        }

        function toggleServiceFields() {
            let serviceType = $('input[name="catering_service_type"]:checked').val();
            $('.service-field').hide();
            $('.service-' + serviceType).show();

            if (serviceType === 'household') {
                $('#delivery_date_label').html('Tanggal Mulai Langganan <span class="text-danger">*</span>');
                $('#delivery_time_label').html('Waktu Penyerahan Harian <span class="text-danger">*</span>');
            } else if (serviceType === 'institution') {
                $('#delivery_date_label').html('Tanggal Kebutuhan / Mulai <span class="text-danger">*</span>');
                $('#delivery_time_label').html('Waktu Pengiriman ke Instansi <span class="text-danger">*</span>');
            } else {
                $('#delivery_date_label').html('Tanggal Acara <span class="text-danger">*</span>');
                $('#delivery_time_label').html('Waktu Penyerahan Acara <span class="text-danger">*</span>');
            }
        }

        function toggleDeliveryMethod() {
            let method = $('input[name="metode_penyerahan"]:checked').val() || 'antar';
            if (method === 'ambil') {
                $('#delivery_address_group').hide();
                $('#delivery_address').prop('required', false);
                $('#pickup_info_box').show();
            } else {
                $('#delivery_address_group').show();
                $('#delivery_address').prop('required', true);
                $('#pickup_info_box').hide();
            }
        }

        function toggleOrderTypeSections() {
            let val = $('input[name="order_type"]:checked').val();
            if (val === 'catering_paket') {
                $('#section_paket').show();
                $('#section_custom').hide();
                $('#package_quantity').prop('required', true);
            } else {
                $('#section_paket').hide();
                $('#section_custom').show();
                $('#package_quantity').prop('required', false);
            }
            calculateTotal();
        }

        $('input[name="metode_penyerahan"]').change(toggleDeliveryMethod);
        toggleDeliveryMethod();

        $('input[name="catering_service_type"]').change(toggleServiceFields);
        toggleServiceFields();

        $('input[name="order_type"]').change(toggleOrderTypeSections);
        toggleOrderTypeSections();

        $('#package_id, #package_quantity').on('input change', calculateTotal);
        $('.custom-menu-qty').on('input change', calculateTotal);

        calculateTotal();

        $('#cateringOrderForm').on('submit', function() {
            const btn = $('#submitOrderBtn');
            if (btn.data('submitted')) {
                return false;
            }
            btn.data('submitted', true);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-2"></i> Memproses Pesanan...');
        });
    });
</script>
@endpush
