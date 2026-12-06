<?php

return [
    'timezone' => 'Asia/Jakarta',

    'reminders' => [
        // Jeda jam setelah pesanan dibuat sebelum pengingat pembayaran dikirim ke pelanggan
        'unpaid_after_hours' => 2,

        // Jeda jam setelah bukti pembayaran diunggah sebelum pengingat verifikasi dikirim ke kasir
        'unverified_payment_after_hours' => 2,

        // Jendela waktu (jam sebelum jadwal penyerahan) untuk pengingat jadwal katering
        'schedule_upcoming_hours' => [24, 2],
    ],
];
