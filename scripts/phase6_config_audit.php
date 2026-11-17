<?php

// Read-only configuration audit. Never print credentials, private names, or URLs.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$safeLocal = app()->environment('local')
    && config('database.default') === 'pgsql'
    && config('database.connections.pgsql.host') === '127.0.0.1'
    && config('database.connections.pgsql.database') === 'sifora_dev';
if (! $safeLocal) {
    fwrite(STDERR, "Audit ditolak: target bukan PostgreSQL lokal sifora_dev.\n");
    exit(1);
}

$publicUrl = (string) config('sifora.documents.public_base_url');
$recipient = trim((string) config('sifora.documents.organization_application_recipient'));
$configuredIdentity = trim((string) config('sifora.documents.signatory_name')) !== ''
    && trim((string) config('sifora.documents.signatory_nip')) !== '';
echo json_encode([
    'database' => '127.0.0.1/sifora_dev (read-only)',
    'public_document_domain_configured' => str_starts_with($publicUrl, 'https://'),
    'organization_application_recipient_configured' => $recipient !== '',
    'permit_signatory_name_and_nip_configured' => $configuredIdentity,
    'organization_documents_officially_approved' => (bool) config('sifora.documents.officially_approved'),
    'application_number_format_has_code_and_version' => str_contains((string) config('sifora.documents.application_number_format'), '{booking_code}')
        && str_contains((string) config('sifora.documents.application_number_format'), '{version}'),
    'statement_number_format_has_code_and_version' => str_contains((string) config('sifora.documents.statement_number_format'), '{booking_code}')
        && str_contains((string) config('sifora.documents.statement_number_format'), '{version}'),
    'permit_number_format_has_code' => str_contains((string) config('sifora.documents.permit_number_format'), '{booking_code}'),
    'organization_proposal_required' => (bool) config('sifora.organization_proposal_required'),
    'organization_wadir_ii_facility_code_count' => count(config('sifora.organization_wadir_ii_facility_codes', [])),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
