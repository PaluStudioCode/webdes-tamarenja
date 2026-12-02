<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Penegakan Penguncian Langganan Website
    |--------------------------------------------------------------------------
    | Jika true, seluruh Portal Publik & Panel Operasional Desa terkunci
    | selama masa aktif langganan tahunan belum dibayar atau kedaluwarsa.
    */
    'enforced' => filter_var(env('BILLING_ENFORCED', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Kredensial Default 1 Akun Pengelola Layanan (Konfirmasi Pembayaran)
    |--------------------------------------------------------------------------
    */
    'owner_name' => env('BILLING_OWNER_NAME', 'PaluStudioCode'),
    'owner_email' => env('BILLING_OWNER_EMAIL', 'billing@tamarenja.desa.id'),
    'owner_password' => env('BILLING_OWNER_PASSWORD', 'password'),

    /*
    |--------------------------------------------------------------------------
    | Tarif Tahunan & Rekening Tujuan Bawaan
    |--------------------------------------------------------------------------
    */
    'default_package_name' => env('BILLING_PACKAGE_NAME', 'Langganan Website Resmi Desa Tahunan'),
    'default_annual_fee' => (int) env('BILLING_ANNUAL_FEE', 2500000),
    'default_bank_name' => env('BILLING_BANK_NAME', 'BNI'),
    'default_bank_account' => env('BILLING_BANK_ACCOUNT', '1340480774'),
    'default_bank_holder' => env('BILLING_BANK_HOLDER', 'DAMSIK'),
    'default_owner_whatsapp' => env('BILLING_OWNER_WHATSAPP', ''),
    'default_payment_note' => env(
        'BILLING_PAYMENT_NOTE',
        'Mohon cantumkan nomor invoice pada berita transfer, lalu unggah bukti transfer melalui formulir di halaman ini untuk konfirmasi aktivasi layanan.',
    ),

    /*
    |--------------------------------------------------------------------------
    | Rincian Komponen Biaya Tahunan Bawaan (Total Tepat Rp 2.500.000 / tahun)
    |--------------------------------------------------------------------------
    | Domain .com (235.000) + Biaya Server (665.901) = 900.901
    | Pajak PPN 11% atas Domain & Server             =  99.099
    | Subtotal Infrastruktur (termasuk PPN 11%)      = 1.000.000
    | Biaya Maintenance & Dukungan Teknis            = 1.500.000
    | Total Paket Tahunan                            = 2.500.000
    */
    'default_breakdown' => [
        [
            'label' => 'Domain .com (1 Tahun)',
            'nominal' => 235000,
            'keterangan' => 'Perpanjangan nama domain resmi desa',
        ],
        [
            'label' => 'Biaya Server & Hosting (1 Tahun)',
            'nominal' => 665901,
            'keterangan' => 'Server aplikasi, basis data & penyimpanan',
        ],
        [
            'label' => 'Pajak PPN 11%',
            'nominal' => 99099,
            'keterangan' => '11% dari biaya domain & server',
        ],
        [
            'label' => 'Biaya Maintenance & Dukungan Teknis (1 Tahun)',
            'nominal' => 1500000,
            'keterangan' => 'Pemeliharaan sistem, backup & perbaikan teknis',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Jendela Pengingat Perpanjangan (Hari Sebelum Masa Aktif Berakhir)
    |--------------------------------------------------------------------------
    */
    'reminder_days' => (int) env('BILLING_REMINDER_DAYS', 30),
];
