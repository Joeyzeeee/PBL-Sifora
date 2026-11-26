<?php

return [
    'demo_mode' => filter_var(env('SIFORA_DEMO_MODE', false), FILTER_VALIDATE_BOOL),
    'allow_external_registration' => filter_var(env('SIFORA_ALLOW_EXTERNAL_REGISTRATION', false), FILTER_VALIDATE_BOOL),
    // Kode fasilitas Graha yang boleh dipakai oleh formulir tamu eksternal.
    'graha_facility_code' => trim((string) env('SIFORA_GRAHA_FACILITY_CODE', 'GRH-01')) ?: 'GRH-01',
    'invoice_due_hours' => 24,
    'invoice_link_days' => 7,
    'staging_demo' => [
        'enabled' => filter_var(env('SIFORA_STAGING_DEMO_ENABLED', false), FILTER_VALIDATE_BOOL),
        'access_minutes' => (int) env('SIFORA_STAGING_DEMO_ACCESS_MINUTES', 60),
    ],
    // Kode fasilitas yang juga memerlukan keputusan Wadir II setelah BAU untuk organisasi.
    'organization_wadir_ii_facility_codes' => array_values(array_filter(array_map('trim', explode(',', (string) env('SIFORA_ORGANIZATION_WADIR_II_FACILITY_CODES', ''))))),
    // Kebijakan proposal organisasi dapat disesuaikan melalui SOP dan konfigurasi deployment BAU.
    'organization_proposal_required' => filter_var(env('SIFORA_ORGANIZATION_PROPOSAL_REQUIRED', true), FILTER_VALIDATE_BOOL),

    // Kebijakan pengiriman email P14: allowlist (default fail-closed di demo), dynamic (kontekstual + rate/budget limit), disabled (kill-switch).
    // Nilai selain allowlist/dynamic/disabled dipaksa fail-closed ke disabled.
    'email_recipient_mode' => (function (): string {
        $raw = env('SIFORA_EMAIL_RECIPIENT_MODE');
        if ($raw === null || trim((string) $raw) === '') {
            return 'allowlist';
        }
        $normalized = mb_strtolower(trim((string) $raw));

        return in_array($normalized, ['allowlist', 'dynamic', 'disabled'], true)
            ? $normalized
            : 'disabled';
    })(),

    // Fail-closed di Production Demo: daftar email uji yang diizinkan menerima email (comma-separated).
    'email_allowlist' => array_values(array_filter(array_map(
        static fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('SIFORA_EMAIL_ALLOWLIST', ''))
    ))),
    'email_allowlist_enforced' => env('SIFORA_EMAIL_ALLOWLIST_ENFORCED') !== null
        ? filter_var(env('SIFORA_EMAIL_ALLOWLIST_ENFORCED'), FILTER_VALIDATE_BOOL)
        : null,

    // Perlindungan anti-abuse & anggaran SMTP harian (mode dynamic / public protection).
    'email_resend_cooldown_seconds' => max(0, (int) env('SIFORA_EMAIL_RESEND_COOLDOWN_SECONDS', 60)),
    'email_recipient_hourly_limit' => max(1, (int) env('SIFORA_EMAIL_RECIPIENT_HOURLY_LIMIT', 5)),
    'email_recipient_daily_limit' => max(1, (int) env('SIFORA_EMAIL_RECIPIENT_DAILY_LIMIT', 10)),
    'email_global_daily_budget' => max(1, (int) env('SIFORA_EMAIL_GLOBAL_DAILY_BUDGET', 100)),
    'email_internal_reserve' => max(0, (int) env('SIFORA_EMAIL_INTERNAL_RESERVE', 20)),

    'documents' => [
        // Aktifkan di production hanya sesudah SOP, identitas, kop, domain, dan penomoran disahkan kampus.
        'officially_approved' => filter_var(env('SIFORA_DOCUMENTS_OFFICIALLY_APPROVED', false), FILTER_VALIDATE_BOOL),
        'institution_name' => env('SIFORA_INSTITUTION_NAME', 'POLITEKNIK NEGERI MALANG'),
        'unit_name' => env('SIFORA_DOCUMENT_UNIT_NAME', 'BAGIAN ADMINISTRASI UMUM'),
        'system_name' => 'SIFORA - SISTEM INFORMASI PEMINJAMAN FASILITAS',
        'public_base_url' => env('SIFORA_PUBLIC_DOCUMENT_BASE_URL'),
        'signatory_title' => env('SIFORA_PERMIT_SIGNATORY_TITLE', 'Wakil Direktur II'),
        'signatory_name' => env('SIFORA_PERMIT_SIGNATORY_NAME'),
        'signatory_nip' => env('SIFORA_PERMIT_SIGNATORY_NIP'),
        // Keputusan pemilik proyek 17 November 2026: tujuan Surat Permohonan organisasi adalah Wadir II.
        'organization_application_recipient' => trim((string) env('SIFORA_ORGANIZATION_APPLICATION_RECIPIENT'))
            ?: 'Wakil Direktur II Politeknik Negeri Malang',
        'application_number_format' => env('SIFORA_APPLICATION_NUMBER_FORMAT', '{booking_code}/PERM/v{version}/{year}'),
        'statement_number_format' => env('SIFORA_STATEMENT_NUMBER_FORMAT', 'SP-TJ/SIFORA/{year}/{booking_code}/v{version}'),
        'permit_number_format' => env('SIFORA_PERMIT_NUMBER_FORMAT', 'SIP/SIFORA/{year}/{booking_code}'),
    ],
];
