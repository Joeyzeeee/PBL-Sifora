<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminUiComponentTest extends TestCase
{
    public function test_status_badge_normalizes_booking_statuses(): void
    {
        $html = Blade::render('<x-admin.status-badge status="revision_required" />');

        $this->assertStringContainsString('Perlu Revisi', $html);
        $this->assertStringContainsString('orange', $html);
    }

    public function test_empty_state_renders_context_and_action(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-admin.empty-state title="Tidak ada pengajuan" description="Coba ubah filter.">
                <x-slot:action><a href="/admin/pengajuan">Bersihkan filter</a></x-slot:action>
            </x-admin.empty-state>
        BLADE);

        $this->assertStringContainsString('Tidak ada pengajuan', $html);
        $this->assertStringContainsString('Bersihkan filter', $html);
    }
}
