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
@php
    $activeService = old('catering_service_type', $selectedServiceType ?? 'household');
    if (!in_array($activeService, ['household', 'event'], true)) {
        $activeService = 'household';
    }
    $activeServing = old('serving_type', $selectedServingType ?? 'nasi_kotak');
    $activeLaukCount = (int) old('lauk_count', 1);
    $activeDeliveryMethod = old('metode_penyerahan', \App\Models\Order::DELIVERY_ANTAR);
    $rumahanMode = $pricingConfig['rumahan_pricing_mode'] ?? 'normal_menu';
    $servings = $pricingConfig['servings'] ?? [];
@endphp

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

                        <!-- 1. JENIS KATERING (2 PILIHAN) -->
                        <h4 class="text-white mb-3"><i class="fa fa-concierge-bell text-primary me-2"></i>1. Pilih Jenis Katering</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <input type="radio" class="btn-check" name="catering_service_type" id="service_household" value="household" {{ $activeService === 'household' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-light w-100 h-100 text-start p-3 rounded-3" for="service_household">
                                    <div class="fw-bold text-primary mb-1"><i class="fa fa-home me-1"></i> Katering Rumahan</div>
                                    <small class="text-muted d-block">Pemesanan berlangganan bulanan atau berkala untuk keluarga &amp; harian.</small>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <input type="radio" class="btn-check" name="catering_service_type" id="service_event" value="event" {{ $activeService === 'event' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-light w-100 h-100 text-start p-3 rounded-3" for="service_event">
                                    <div class="fw-bold text-primary mb-1"><i class="fa fa-calendar-check me-1"></i> Katering Acara</div>
                                    <small class="text-muted d-block">Pemesanan khusus acara (rapat, syukuran, seminar, pengajian, pesta).</small>
                                </label>
                            </div>
                            @error('catering_service_type')
                                <div class="col-12"><small class="text-danger">{{ $message }}</small></div>
                            @enderror
                        </div>

                        <hr class="border-secondary my-4">

                        <!-- 2. DATA PEMESAN & KEBUTUHAN -->
                        <h4 class="text-white mb-4"><i class="fa fa-user-edit text-primary me-2"></i>2. Data Pemesan &amp; Kebutuhan</h4>
                        <div class="row g-3 mb-4">
                            <!-- Field Khusus Katering Rumahan -->
                            <div class="col-md-6 service-field service-household">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('subscription_period') is-invalid @enderror" id="subscription_period" name="subscription_period" value="{{ old('subscription_period', '1 Bulan') }}" placeholder="Contoh: 1 Bulan">
                                    <label for="subscription_period">Periode Langganan (Misal: 1 Bulan) <span class="text-danger">*</span></label>
                                    @error('subscription_period')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6 service-field service-household">
                                <div class="form-floating">
                                    <input type="text" class="form-control @error('schedule_info') is-invalid @enderror" id="schedule_info" name="schedule_info" value="{{ old('schedule_info') }}" placeholder="Contoh: Senin - Jumat, Makan Siang">
                                    <label for="schedule_info">Catatan Jadwal Pengiriman (Opsional)</label>
                                    @error('schedule_info')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Field Khusus Katering Acara -->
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
                                    <label for="delivery_date" id="delivery_date_label">Tanggal Mulai Langganan <span class="text-danger">*</span></label>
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

                        <!-- 3. JENIS PENYAJIAN & PILIHAN MENU -->
                        <h4 class="text-white mb-3"><i class="fa fa-utensils text-primary me-2"></i>3. Jenis Penyajian &amp; Pilihan Menu</h4>

                        <div class="alert alert-info border-0 small mb-3" id="rumahanPricingNotice" style="display: none;">
                            <i class="fa fa-info-circle me-1"></i>
                            <strong>Info Harga Katering Rumahan:</strong>
                            @if($rumahanMode === 'normal_menu')
                                Menggunakan <strong>harga menu normal katalog (Rp14.000 – Rp17.000/porsi)</strong> sesuai pilihan menu yang Anda pilih.
                            @else
                                Menggunakan tarif penyajian katering sesuai jenis penyajian dan jumlah lauk yang dipilih.
                            @endif
                        </div>

                        <div class="row g-2 mb-4">
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="serving_type" id="serving_nasi_kotak" value="nasi_kotak" {{ $activeServing === 'nasi_kotak' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-primary w-100 h-100 text-start p-3 rounded-3" for="serving_nasi_kotak">
                                    <div class="fw-bold"><i class="fa fa-box me-1"></i> Nasi Kotak</div>
                                    <small class="d-block opacity-75">Tanpa minimal porsi</small>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="serving_type" id="serving_prasmanan" value="prasmanan" {{ $activeServing === 'prasmanan' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-primary w-100 h-100 text-start p-3 rounded-3" for="serving_prasmanan">
                                    <div class="fw-bold"><i class="fa fa-concierge-bell me-1"></i> Prasmanan</div>
                                    <small class="d-block opacity-75">Min. {{ $servings['prasmanan']['min_order'] ?? 100 }} porsi (1 / 2 lauk)</small>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="serving_type" id="serving_tanpa_prasmanan" value="tanpa_prasmanan" {{ $activeServing === 'tanpa_prasmanan' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-primary w-100 h-100 text-start p-3 rounded-3" for="serving_tanpa_prasmanan">
                                    <div class="fw-bold"><i class="fa fa-utensils me-1"></i> Tanpa Prasmanan</div>
                                    <small class="d-block opacity-75">1 atau 2 lauk pilihan</small>
                                </label>
                            </div>
                            @error('serving_type')
                                <div class="col-12"><small class="text-danger">{{ $message }}</small></div>
                            @enderror
                        </div>

                        <!-- SECTION A: NASI KOTAK (PILIH MENU & PORSI DARI KATALOG) -->
                        <div id="section_nasi_kotak" style="{{ $activeServing === 'nasi_kotak' ? '' : 'display: none;' }}">
                            <div class="alert alert-warning border-0 small mb-3" id="nasiKotakInfoBox">
                                <i class="fa fa-check-circle me-1"></i> <strong>Nasi Kotak:</strong> Pilih menu &amp; variasi lauk dari katalog di bawah (tanpa minimal pemesanan).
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
                                                    <small class="text-primary fw-bold menu-price-badge" data-normal-price="{{ $menu->price }}">{{ $menu->formatted_price }}</small>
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
                                                    <input type="number" name="menu_quantities[{{ $menu->id }}]" class="form-control custom-menu-qty" data-menu-id="{{ $menu->id }}" data-name="{{ $menu->name }}" data-price="{{ $menu->price }}" min="0" value="{{ $defaultQty }}" placeholder="0">
                                                    <span class="input-group-text">box</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- SECTION B: PRASMANAN & TANPA PRASMANAN (1 ATAU 2 LAUK DARI KATALOG + OPSIONAL MINUMAN) -->
                        <div id="section_prasmanan_like" style="{{ in_array($activeServing, ['prasmanan', 'tanpa_prasmanan'], true) ? '' : 'display: none;' }}">
                            <div class="alert alert-warning border-0 small mb-3" id="servingInfoBox">
                                <i class="fa fa-info-circle me-1"></i> Pilih jumlah lauk (1 atau 2 lauk), menu lauk dari katalog, dan jumlah porsi.
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label text-white fw-bold small">Jumlah Lauk <span class="text-danger">*</span></label>
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check" name="lauk_count" id="lauk_1" value="1" {{ $activeLaukCount === 1 ? 'checked' : '' }} autocomplete="off">
                                        <label class="btn btn-outline-light" for="lauk_1">1 Lauk</label>

                                        <input type="radio" class="btn-check" name="lauk_count" id="lauk_2" value="2" {{ $activeLaukCount === 2 ? 'checked' : '' }} autocomplete="off">
                                        <label class="btn btn-outline-light" for="lauk_2">2 Lauk</label>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="number" class="form-control @error('serving_quantity') is-invalid @enderror" id="serving_quantity" name="serving_quantity" value="{{ old('serving_quantity', 100) }}" min="1" placeholder="Porsi">
                                        <label for="serving_quantity">Jumlah Porsi (<span id="servingMinLabel">Min. 1</span>)</label>
                                        @error('serving_quantity')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Pilihan Lauk 1 & Lauk 2 dari Katalog Menus -->
                            @for($slot = 0; $slot < 2; $slot++)
                                @php
                                    $oldLaukId = old("lauk_menu_ids.{$slot}");
                                    $oldLaukVar = old("lauk_variants.{$slot}");
                                @endphp
                                <div class="card bg-secondary bg-opacity-25 border border-secondary p-3 mb-3 lauk-slot" id="lauk_slot_{{ $slot }}" style="{{ $slot === 1 && $activeLaukCount < 2 ? 'display: none;' : '' }}">
                                    <h6 class="text-warning fw-bold mb-2">Pilihan Lauk {{ $slot + 1 }}</h6>
                                    <div class="row g-2">
                                        <div class="col-md-7">
                                            <select name="lauk_menu_ids[{{ $slot }}]" class="form-select form-select-sm lauk-menu-select" data-slot="{{ $slot }}">
                                                <option value="">-- Pilih Menu Lauk {{ $slot + 1 }} --</option>
                                                @foreach($menus as $menu)
                                                    <option value="{{ $menu->id }}"
                                                        data-price="{{ $menu->price }}"
                                                        data-variants='@json($menu->variant_list)'
                                                        {{ $oldLaukId == $menu->id ? 'selected' : '' }}>
                                                        {{ $menu->name }} (Normal: {{ $menu->formatted_price }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <select name="lauk_variants[{{ $slot }}]" class="form-select form-select-sm lauk-variant-select" data-slot="{{ $slot }}" data-old="{{ $oldLaukVar }}">
                                                <option value="">-- Variasi (jika ada) --</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            @endfor

                            <!-- Tambahan Minuman Prasmanan -->
                            <div class="form-check form-switch bg-secondary bg-opacity-25 border border-secondary rounded p-3 ps-5 mb-2" id="drinkAddonWrapper">
                                <input class="form-check-input" type="checkbox" id="include_drink" name="include_drink" value="1" {{ old('include_drink') ? 'checked' : '' }}>
                                <label class="form-check-label text-white fw-bold" for="include_drink">
                                    Tambahan Minuman Prasmanan (+ Rp {{ number_format($servings['prasmanan']['drink_addon_price'] ?? 5000, 0, ',', '.') }} / porsi)
                                </label>
                                <small class="text-muted d-block">Opsional: tambah paket minuman untuk setiap porsi prasmanan.</small>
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
                        <span class="text-muted">Jenis Katering:</span>
                        <strong id="displayServiceType">Katering Rumahan</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Penyajian:</span>
                        <strong id="displayServingType">Nasi Kotak</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2" id="rowLaukInfo" style="display: none !important;">
                        <span class="text-muted">Pilihan Lauk:</span>
                        <strong id="displayLaukInfo">-</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2" id="rowDrinkInfo" style="display: none !important;">
                        <span class="text-muted">Tambahan Minuman:</span>
                        <strong class="text-info" id="displayDrinkInfo">-</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Harga / Porsi:</span>
                        <strong id="displayUnitPrice">-</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Porsi:</span>
                        <strong id="displayTotalQty">0 Porsi</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal:</span>
                        <strong id="displaySubtotal">Rp 0</strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fs-5 fw-bold text-dark">Estimasi Total:</span>
                        <h4 class="text-primary fw-bold mb-0" id="displayFinalTotal">Rp 0</h4>
                    </div>

                    <div id="bonusAlertBox" class="alert alert-warning border border-warning p-3 rounded mb-3" style="display: none;">
                        <h6 class="fw-bold text-dark mb-1"><i class="fa fa-gift text-danger me-1"></i> Selamat! Anda Dapat Bonus:</h6>
                        <small class="text-dark fw-semibold" id="bonusAlertText">Gratis 1 Loyang Bolu Spesial Kedai Agung!</small>
                    </div>

                    <div class="alert alert-light border p-3 small mb-0">
                        <h6 class="fw-bold mb-1"><i class="fa fa-qrcode text-primary me-1"></i> Pembayaran QRIS &amp; Manual:</h6>
                        <p class="mb-0 text-muted">Setelah menekan tombol <strong>Konfirmasi Pesanan</strong>, Anda akan langsung diarahkan ke halaman pembayaran CV. Kedai Agung.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const CATERING_PRICING = @json($pricingConfig);

    $(document).ready(function () {
        function getServiceType() {
            return $('input[name="catering_service_type"]:checked').val() || 'household';
        }

        function getServingType() {
            return $('input[name="serving_type"]:checked').val() || 'nasi_kotak';
        }

        function useServingTariff() {
            return getServiceType() === 'event' || (CATERING_PRICING.rumahan_pricing_mode === 'serving_tariff');
        }

        function syncLaukVariants(slot) {
            const menuSelect = $('.lauk-menu-select[data-slot="' + slot + '"]');
            const variantSelect = $('.lauk-variant-select[data-slot="' + slot + '"]');
            const selectedOption = menuSelect.find('option:selected');
            const variants = selectedOption.data('variants') || [];
            const oldVal = variantSelect.attr('data-old') || variantSelect.val();

            variantSelect.empty().append('<option value="">-- Variasi (jika ada) --</option>');
            if (Array.isArray(variants) && variants.length > 0) {
                variants.forEach(function (v) {
                    const selected = (v === oldVal) ? 'selected' : '';
                    variantSelect.append('<option value="' + $('<div>').text(v).html() + '" ' + selected + '>' + $('<div>').text(v).html() + '</option>');
                });
                variantSelect.prop('disabled', false);
            } else {
                variantSelect.prop('disabled', true);
            }
            variantSelect.removeAttr('data-old');
        }

        function syncRequiredFields() {
            const serviceType = getServiceType();
            const servingType = getServingType();
            const laukCount = parseInt($('input[name="lauk_count"]:checked').val()) || 1;
            const isNasiKotak = servingType === 'nasi_kotak';

            $('#subscription_period').prop('required', serviceType === 'household');
            $('#event_type').prop('required', serviceType === 'event');
            $('#serving_quantity').prop('required', !isNasiKotak);

            $('.lauk-menu-select').each(function () {
                const slot = parseInt($(this).data('slot'));
                const activeSlot = !isNasiKotak && slot < laukCount;
                $(this).prop('required', activeSlot);
                const variantSelect = $('.lauk-variant-select[data-slot="' + slot + '"]');
                const hasVariants = !variantSelect.prop('disabled') && variantSelect.find('option').length > 1;
                variantSelect.prop('required', activeSlot && hasVariants);
            });

            $('.custom-menu-qty').each(function () {
                const menuId = $(this).data('menu-id');
                const qty = parseInt($(this).val()) || 0;
                const select = $('.menu-variant-select[data-menu-id="' + menuId + '"]');
                if (select.length) {
                    select.prop('required', isNasiKotak && qty > 0);
                }
            });
        }

        function calculateTotal() {
            const serviceType = getServiceType();
            const servingType = getServingType();
            const servingCfg = (CATERING_PRICING.servings && CATERING_PRICING.servings[servingType]) ? CATERING_PRICING.servings[servingType] : {};
            const isTariffMode = useServingTariff();

            $('#displayServiceType').text(serviceType === 'event' ? 'Katering Acara' : 'Katering Rumahan');
            $('#displayServingType').text(servingCfg.label || servingType);

            // Update harga label pada katalog Nasi Kotak
            const nkTariff = parseFloat(CATERING_PRICING.servings.nasi_kotak.price_per_portion) || 23000;
            $('.menu-price-badge').each(function () {
                const normalPrice = parseFloat($(this).data('normal-price')) || 0;
                const shownPrice = isTariffMode ? nkTariff : normalPrice;
                $(this).text('Rp ' + shownPrice.toLocaleString('id-ID') + '/porsi');
            });

            let totalQty = 0;
            let subtotal = 0;
            let unitPriceDisplay = '-';

            if (servingType === 'nasi_kotak') {
                $('#rowLaukInfo').attr('style', 'display: none !important;');
                $('#rowDrinkInfo').attr('style', 'display: none !important;');

                $('.custom-menu-qty').each(function () {
                    const qty = parseInt($(this).val()) || 0;
                    const normalPrice = parseFloat($(this).data('price')) || 0;
                    const unitPrice = isTariffMode ? nkTariff : normalPrice;
                    if (qty > 0) {
                        totalQty += qty;
                        subtotal += unitPrice * qty;
                    }
                });

                unitPriceDisplay = isTariffMode
                    ? ('Rp ' + nkTariff.toLocaleString('id-ID'))
                    : 'Sesuai menu normal';
            } else {
                const laukCount = parseInt($('input[name="lauk_count"]:checked').val()) || 1;
                const minOrder = parseInt(servingCfg.min_order) || 1;
                const qtyInput = $('#serving_quantity');
                qtyInput.attr('min', minOrder);
                $('#servingMinLabel').text(minOrder > 1 ? ('Min. ' + minOrder) : 'Tanpa minimal');

                const qty = parseInt(qtyInput.val()) || 0;
                totalQty = qty;

                const includeDrink = (servingType === 'prasmanan') && $('#include_drink').is(':checked');
                const drinkPrice = includeDrink ? (parseFloat(servingCfg.drink_addon_price) || 5000) : 0;

                let basePrice = 0;
                if (isTariffMode) {
                    basePrice = parseFloat((servingCfg.prices_by_lauk && servingCfg.prices_by_lauk[laukCount]) ? servingCfg.prices_by_lauk[laukCount] : 0);
                } else {
                    for (let i = 0; i < laukCount; i++) {
                        const opt = $('.lauk-menu-select[data-slot="' + i + '"] option:selected');
                        basePrice += parseFloat(opt.data('price')) || 0;
                    }
                }

                const unitPrice = basePrice + drinkPrice;
                subtotal = unitPrice * qty;
                unitPriceDisplay = 'Rp ' + unitPrice.toLocaleString('id-ID');

                $('#rowLaukInfo').attr('style', '');
                $('#displayLaukInfo').text(laukCount + ' Lauk');

                if (servingType === 'prasmanan') {
                    $('#rowDrinkInfo').attr('style', '');
                    $('#displayDrinkInfo').text(includeDrink ? ('+ Rp ' + drinkPrice.toLocaleString('id-ID') + '/porsi') : 'Tidak');
                } else {
                    $('#rowDrinkInfo').attr('style', 'display: none !important;');
                }
            }

            syncRequiredFields();

            $('#displayUnitPrice').text(unitPriceDisplay);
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
            const serviceType = getServiceType();
            $('.service-field').hide();
            $('.service-' + serviceType).show();

            if (serviceType === 'household') {
                $('#rumahanPricingNotice').show();
                $('#delivery_date_label').html('Tanggal Mulai Langganan <span class="text-danger">*</span>');
                $('#delivery_time_label').html('Waktu Penyerahan Harian <span class="text-danger">*</span>');
            } else {
                $('#rumahanPricingNotice').hide();
                $('#delivery_date_label').html('Tanggal Acara <span class="text-danger">*</span>');
                $('#delivery_time_label').html('Waktu Penyerahan Acara <span class="text-danger">*</span>');
            }
            calculateTotal();
        }

        function toggleDeliveryMethod() {
            const method = $('input[name="metode_penyerahan"]:checked').val() || 'antar';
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

        function toggleServingSections() {
            const servingType = getServingType();
            if (servingType === 'nasi_kotak') {
                $('#section_nasi_kotak').show();
                $('#section_prasmanan_like').hide();
            } else {
                $('#section_nasi_kotak').hide();
                $('#section_prasmanan_like').show();

                const servingCfg = CATERING_PRICING.servings[servingType] || {};
                const minOrder = parseInt(servingCfg.min_order) || 1;
                const qtyInput = $('#serving_quantity');
                if ((parseInt(qtyInput.val()) || 0) < minOrder) {
                    qtyInput.val(minOrder);
                }

                if (servingType === 'prasmanan') {
                    $('#drinkAddonWrapper').show();
                    $('#servingInfoBox').html('<i class="fa fa-info-circle me-1"></i> <strong>Prasmanan:</strong> Minimal <strong>' + minOrder + ' porsi</strong>. Pilih 1 atau 2 lauk dari katalog menu.');
                } else {
                    $('#drinkAddonWrapper').hide();
                    $('#include_drink').prop('checked', false);
                    $('#servingInfoBox').html('<i class="fa fa-info-circle me-1"></i> <strong>Tanpa Prasmanan:</strong> Pilih 1 atau 2 lauk dari katalog menu.');
                }
            }
            calculateTotal();
        }

        function toggleLaukSlots() {
            const laukCount = parseInt($('input[name="lauk_count"]:checked').val()) || 1;
            if (laukCount >= 2) {
                $('#lauk_slot_1').show();
            } else {
                $('#lauk_slot_1').hide();
            }
            calculateTotal();
        }

        syncLaukVariants(0);
        syncLaukVariants(1);

        $('input[name="metode_penyerahan"]').change(toggleDeliveryMethod);
        toggleDeliveryMethod();

        $('input[name="catering_service_type"]').change(toggleServiceFields);
        toggleServiceFields();

        $('input[name="serving_type"]').change(toggleServingSections);
        toggleServingSections();

        $('input[name="lauk_count"]').change(toggleLaukSlots);
        toggleLaukSlots();

        $('.lauk-menu-select').change(function () {
            syncLaukVariants($(this).data('slot'));
            calculateTotal();
        });

        $('.custom-menu-qty, #serving_quantity').on('input change', calculateTotal);
        $('#include_drink').change(calculateTotal);
    });
</script>
@endpush
