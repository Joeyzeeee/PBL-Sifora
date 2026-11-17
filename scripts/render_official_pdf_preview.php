<?php

use App\Models\Booking;
use App\Models\GeneratedDocument;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Support\SimplePdf;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment(['local', 'testing'])
    || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.host') !== '127.0.0.1'
    || config('database.connections.pgsql.database') !== 'sifora_dev') {
    fwrite(STDERR, "Preview hanya boleh memakai PostgreSQL lokal 127.0.0.1/sifora_dev.\n");
    exit(1);
}

$code = $argv[1] ?? null;
if (! is_string($code) || ! preg_match('/^EXT-\d{8}-[A-Z0-9]{6}$/D', $code)) {
    fwrite(STDERR, "Gunakan: php scripts/render_official_pdf_preview.php EXT-YYYYMMDD-XXXXXX\n");
    exit(1);
}

$booking = Booking::with(['guestApplicant', 'facility', 'sessions', 'payments', 'invoices.payment'])
    ->where('booking_code', $code)
    ->where('applicant_type', 'external')
    ->whereNull('user_id')
    ->firstOrFail();
$invoice = $booking->invoices->firstOrFail();
$document = GeneratedDocument::where('booking_id', $booking->id)->whereNull('revoked_at')->firstOrFail();
$factory = app(OfficialDocumentDataFactory::class);

$output = base_path('output/pdf');
if (! is_dir($output) && ! mkdir($output, 0775, true) && ! is_dir($output)) {
    throw new RuntimeException('Folder output/pdf tidak dapat dibuat.');
}

$invoicePath = $output.'/SIFORA-Invoice-Graha-Redesain.pdf';
$permitPath = $output.'/SIFORA-Surat-Izin-Graha-Redesain.pdf';
file_put_contents($invoicePath, SimplePdf::renderInvoice($factory->invoice($invoice)));
file_put_contents($permitPath, SimplePdf::renderPermit($factory->permit(
    $booking,
    $document->document_number,
    $document->generated_at,
    null,
)));

echo $invoicePath.PHP_EOL.$permitPath.PHP_EOL;
