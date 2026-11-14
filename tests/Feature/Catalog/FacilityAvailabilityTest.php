<?php

namespace Tests\Feature\Catalog;

use App\Models\Facility;
use App\Support\FacilityAvailability;

class FacilityAvailabilityTest extends CatalogTestCase
{
    public function test_parse_window_accepts_valid_input(): void
    {
        [$window, $errors] = FacilityAvailability::parseWindow($this->testDate(), '09:00', '11:30');

        $this->assertSame([], $errors);
        $this->assertSame('09:00', $window['start']->format('H:i'));
        $this->assertSame('11:30', $window['end']->format('H:i'));
    }

    public function test_parse_window_is_empty_without_input(): void
    {
        $this->assertSame([null, []], FacilityAvailability::parseWindow('', '', ''));
    }

    public function test_parse_window_reports_errors(): void
    {
        [, $missing] = FacilityAvailability::parseWindow($this->testDate(), '', '');
        $this->assertArrayHasKey('start', $missing);
        $this->assertArrayHasKey('end', $missing);

        [, $badDate] = FacilityAvailability::parseWindow('2026-13-45', '09:00', '10:00');
        $this->assertArrayHasKey('date', $badDate);

        [, $reversed] = FacilityAvailability::parseWindow($this->testDate(), '10:00', '09:00');
        $this->assertArrayHasKey('end', $reversed);

        [, $past] = FacilityAvailability::parseWindow(now()->subDays(2)->format('Y-m-d'), '09:00', '10:00');
        $this->assertArrayHasKey('date', $past);
    }

    public function test_reason_reports_blocked_booked_closed_and_free(): void
    {
        $facility = Facility::factory()->create(['opening_time' => '07:00:00', 'closing_time' => '20:00:00']);
        $this->makeBlock($facility, $this->at(8), $this->at(9));
        $this->makeBooking($facility, 'submitted', $this->at(10), $this->at(11));

        $this->assertSame(FacilityAvailability::REASON_BLOCKED, FacilityAvailability::reason($facility, $this->at(8, 30), $this->at(9, 30)));
        $this->assertSame(FacilityAvailability::REASON_BOOKED, FacilityAvailability::reason($facility, $this->at(10, 30), $this->at(11, 30)));
        $this->assertSame(FacilityAvailability::REASON_CLOSED_HOURS, FacilityAvailability::reason($facility, $this->at(21), $this->at(22)));
        $this->assertNull(FacilityAvailability::reason($facility, $this->at(13), $this->at(14)));
        $this->assertNull(FacilityAvailability::reason($facility, $this->at(10)->addDay(), $this->at(11)->addDay()));

        $facility->update(['status' => 'inactive']);
        $this->assertSame(FacilityAvailability::REASON_INACTIVE, FacilityAvailability::reason($facility->fresh(), $this->at(13), $this->at(14)));
    }

    public function test_status_map_reports_open_in_use_blocked_and_closed(): void
    {
        $all = ['opening_time' => '00:00:00', 'closing_time' => '23:59:59'];
        $open = Facility::factory()->create($all);
        $inUse = Facility::factory()->create($all);
        $blocked = Facility::factory()->create($all);
        $closed = Facility::factory()->create(['opening_time' => '13:00:00', 'closing_time' => '20:00:00']);

        $at = $this->at(12);
        $this->makeBooking($inUse, 'approved', $this->at(11), $this->at(13));
        $this->makeBlock($blocked, $this->at(11), $this->at(13));

        $map = FacilityAvailability::statusMap(collect([$open, $inUse, $blocked, $closed]), $at);

        $this->assertSame('open', $map[$open->id]);
        $this->assertSame('in_use', $map[$inUse->id]);
        $this->assertSame('blocked', $map[$blocked->id]);
        $this->assertSame('closed', $map[$closed->id]);
    }
}
