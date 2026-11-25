<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Services\Booking\OrganizationApprovalService;
use App\Support\StagingDemoMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GrahaRateController extends Controller
{
    public function store(Request $request, Facility $facility): RedirectResponse
    {
        abort_unless($facility->code === config('sifora.graha_facility_code'), 404);
        $raw = trim((string) $request->input('daily_amount'));
        if (preg_match('/^(?:\d+|\d{1,3}(?:\.\d{3})+)$/', $raw)) {
            $request->merge(['daily_amount' => str_replace('.', '', $raw)]);
        }
        $data = $request->validate([
            'daily_amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'effective_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['required', 'string', 'max:1000'],
        ]);
        if (app(StagingDemoMode::class)->enabled() && ! str_contains($data['note'], StagingDemoMode::LABEL)) {
            $data['note'] = StagingDemoMode::LABEL."\n".$data['note'];
        }
        FacilityDailyRate::create([
            'facility_id' => $facility->id,
            'daily_amount' => $data['daily_amount'],
            'effective_date' => $data['effective_date'],
            'status' => 'pending',
            'proposed_by' => $request->user()->id,
            'note' => $data['note'],
        ]);

        return redirect()->route('admin.fasilitas', ['edit' => $facility->code])
            ->with('success', 'Usulan tarif harian dikirim untuk pengesahan pimpinan.');
    }

    public function decide(Request $request, FacilityDailyRate $rate): RedirectResponse
    {
        $user = $request->user();
        $authority = app(OrganizationApprovalService::class);
        abort_unless(
            $authority->hasActiveAppointment($user, ['wadir_ii']),
            403,
            'Hanya Wakil Direktur II dengan penugasan aktif yang berwenang mengesahkan tarif harian Graha.'
        );

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($rate, $request, $data): void {
            $facility = Facility::whereKey($rate->facility_id)->lockForUpdate()->firstOrFail();
            abort_unless($facility->code === config('sifora.graha_facility_code'), 404);
            $rate = FacilityDailyRate::whereKey($rate->id)->lockForUpdate()->firstOrFail();
            if ($rate->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Tarif ini sudah diputuskan.']);
            }
            $decisionNote = ($data['note'] ?? null) ?: $rate->note;
            if (str_contains((string) $rate->note, StagingDemoMode::LABEL)
                && ! str_contains((string) $decisionNote, StagingDemoMode::LABEL)) {
                $decisionNote = StagingDemoMode::LABEL."\n".$decisionNote;
            }
            $rate->update([
                'status' => $data['decision'],
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'note' => $decisionNote,
            ]);
            if ($data['decision'] === 'approved' && $rate->effective_date->isPast()
                && ! app(StagingDemoMode::class)->isSimulationRate($rate)) {
                $facility->update(['rental_price' => $rate->daily_amount, 'requires_payment' => true]);
            }
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'graha_rate.'.$data['decision'],
                'subject_type' => FacilityDailyRate::class,
                'subject_id' => $rate->id,
                'description' => 'Keputusan tarif harian Graha: '.$data['decision'],
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('status', 'Keputusan tarif harian berhasil disimpan.');
    }
}
