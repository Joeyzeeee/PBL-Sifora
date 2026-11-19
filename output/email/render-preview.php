<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$examples = [
    'tracking' => [
        'title' => 'Tautan pribadi terbaru',
        'paragraphs' => ['Tautan baru di bawah menggantikan tautan lacak sebelumnya. Verifikasi email diperlukan untuk menerima tagihan.'],
        'rows' => ['Kode pengajuan' => 'EXT-PRATINJAU'],
        'actions' => [
            ['label' => 'Verifikasi Email', 'url' => '#verifikasi'],
            ['label' => 'Lacak Pengajuan', 'url' => '#lacak'],
        ],
        'note' => 'Tautan lacak berlaku 90 hari; tautan verifikasi email berlaku 2 hari. Jangan bagikan tautan pribadi ini.',
    ],
    'payment' => [
        'title' => 'Pembayaran terverifikasi',
        'paragraphs' => ['Pembayaran pengajuan Anda telah diverifikasi oleh sistem. Surat Izin yang telah diterbitkan tersedia sebagai PDF.'],
        'rows' => ['Kode pengajuan' => 'EXT-PRATINJAU', 'Nomor invoice' => 'INV-PRATINJAU',
            'Fasilitas' => 'Graha Polinema', 'Total pembayaran' => 'Rp 1.000.000'],
        'actions' => [
            ['label' => 'Unduh Surat Izin (PDF)', 'url' => '#unduh'],
            ['label' => 'Lacak Pengajuan', 'url' => '#lacak'],
        ],
        'note' => 'Kedua tautan berlaku 7 hari. Jika kedaluwarsa, minta tautan pribadi baru melalui halaman Lacak. Jangan bagikan email ini.',
    ],
];

foreach ($examples as $name => $data) {
    $html = view('emails.notification', $data)->render();
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(dirname(__DIR__, 2).'/public/assets/sifora/logo.png'));
    file_put_contents(__DIR__."/{$name}.html", str_replace(asset('assets/sifora/logo.png'), $logo, $html));
}
