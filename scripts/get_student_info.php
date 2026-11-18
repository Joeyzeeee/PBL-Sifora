<?php

use App\Models\User;
use App\Services\Booking\OrganizationApprovalService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$orgSvc = app(OrganizationApprovalService::class);
foreach (User::role('student')->get() as $s) {
    echo "Student: {$s->name} ({$s->login_id})\n";
    $memberships = $s->activeMemberships()->with('organization')->get();
    foreach ($memberships as $m) {
        echo "  - Org: {$m->organization?->name} | Pos: {$m->position}\n";
    }
    $canOrg = $orgSvc->hasActiveAppointment($s, ['chair', 'vice_chair']);
    $canBem = $orgSvc->hasActiveAppointment($s, ['bem_president', 'bem_vice_president']);
    echo "  - canApproveOrg: " . ($canOrg ? 'YES' : 'NO') . " | canApproveBem: " . ($canBem ? 'YES' : 'NO') . "\n";
}
