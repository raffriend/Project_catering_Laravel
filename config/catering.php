<?php

return [
    'timezone' => 'Asia/Jakarta',

    'reminders' => [
        // Jeda jam setelah pesanan dibuat sebelum pengingat pembayaran dikirim ke pelanggan
        'unpaid_after_hours' => 2,

        // Jeda jam setelah bukti pembayaran diunggah sebelum pengingat verifikasi dikirim ke karyawan
        'unverified_payment_after_hours' => 2,

        // Jendela waktu (jam sebelum jadwal penyerahan) untuk pengingat jadwal katering
        'schedule_upcoming_hours' => [24, 2],
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Tarif Penyajian & Jenis Katering (Single Source of Truth)
    |--------------------------------------------------------------------------
    | - rumahan_pricing_mode:
    |   'normal_menu'    => Katering Rumahan memakai harga menu normal (Rp14.000 - Rp17.000/porsi)
    |   'serving_tariff' => Katering Rumahan memakai tarif penyajian yang sama dengan Katering Acara
    |
    | - tanpa_prasmanan.min_order:
    |   1 (tanpa minimal) atau 100 (minimal 100 porsi) sesuai keputusan bisnis.
    */
    'pricing' => [
        'rumahan_pricing_mode' => 'normal_menu',

        'servings' => [
            'nasi_kotak' => [
                'label' => 'Nasi Kotak',
                'price_per_portion' => 23000,
                'min_order' => 1,
                'allowed_lauk_counts' => [1],
                'drink_addon_price' => 0,
            ],
            'prasmanan' => [
                'label' => 'Prasmanan',
                'prices_by_lauk' => [
                    1 => 25000,
                    2 => 38000,
                ],
                'min_order' => 100,
                'allowed_lauk_counts' => [1, 2],
                'drink_addon_price' => 5000,
            ],
            'tanpa_prasmanan' => [
                'label' => 'Tanpa Prasmanan',
                'prices_by_lauk' => [
                    1 => 30000,
                    2 => 45000,
                ],
                'min_order' => 1,
                'allowed_lauk_counts' => [1, 2],
                'drink_addon_price' => 0,
            ],
        ],
    ],
];
