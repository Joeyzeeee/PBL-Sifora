<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Modul Operasional & Maintenance SIFORA
    |--------------------------------------------------------------------------
    |
    | Durasi maintenance wajib diatur pada setiap fasilitas melalui dashboard
    | BAU. Tidak ada durasi pengganti global untuk konfirmasi booking.
    |
    */

    // Tugas maintenance baru dijadwalkan setelah booking benar-benar approved.
    // Slot awaiting_payment tetap ditahan oleh pemeriksaan ketersediaan booking.
    'schedule_on_awaiting_payment' => false,

    // MVP: tugas otomatis hanya membuat blokir waktu, tanpa penugasan petugas.
    'auto_assign_staff' => false,

    // Masa berlaku tautan akses tugas tanpa login untuk petugas maintenance.
    'token_ttl_days' => (int) env('MAINTENANCE_TOKEN_TTL_DAYS', 7),

    // Pembatasan percobaan verifikasi identitas petugas pada portal publik.
    'max_verification_attempts' => (int) env('MAINTENANCE_MAX_ATTEMPTS', 5),
    'verification_lockout_minutes' => (int) env('MAINTENANCE_LOCKOUT_MINUTES', 15),

    // Disk privat untuk menyimpan foto dokumentasi & temuan kerusakan.
    'photo_disk' => env('MAINTENANCE_PHOTO_DISK', 'local'),
    'photo_max_kb' => (int) env('MAINTENANCE_PHOTO_MAX_KB', 4096),
    'photo_max_files' => 6,

    // Item checklist standar yang dapat diperluas per fasilitas via JSON template.
    'default_checklist_items' => [
        [
            'key' => 'area_cleanliness',
            'label' => 'Kebersihan area',
            'category' => 'Kebersihan',
        ],
        [
            'key' => 'building_condition',
            'label' => 'Kondisi bangunan atau area',
            'category' => 'Struktur',
        ],
        [
            'key' => 'equipment_condition',
            'label' => 'Kondisi peralatan & perlengkapan',
            'category' => 'Peralatan',
        ],
        [
            'key' => 'inventory_completeness',
            'label' => 'Kelengkapan inventaris',
            'category' => 'Inventaris',
        ],
        [
            'key' => 'electrical_safety',
            'label' => 'Kondisi listrik & perlengkapan keselamatan',
            'category' => 'Keselamatan',
        ],
        [
            'key' => 'replacement_need',
            'label' => 'Kebutuhan penggantian komponen',
            'category' => 'Suku Cadang',
        ],
    ],

    'checklist_statuses' => [
        'baik' => 'Baik / Layak',
        'perlu_perhatian' => 'Perlu Perhatian',
        'rusak' => 'Rusak / Bermasalah',
        'tidak_relevan' => 'Tidak Relevan',
    ],

    'inspection_results' => [
        'no_issue' => 'Tidak ada masalah',
        'minor_finding' => 'Ada temuan ringan',
        'needs_repair' => 'Perlu perbaikan',
        'unsafe' => 'Fasilitas tidak aman digunakan',
    ],

    'severity_levels' => [
        'low' => 'Ringan',
        'medium' => 'Sedang',
        'high' => 'Berat',
        'critical' => 'Kritis / Keselamatan',
    ],

    'block_types' => [
        'handover' => 'Pengosongan & Serah Terima',
        'maintenance' => 'Maintenance Pasca Peminjaman',
        'cleaning' => 'Blokir Pembersihan',
        'repair' => 'Blokir Perbaikan',
        'manual' => 'Blokir Manual BAU',
    ],
];

