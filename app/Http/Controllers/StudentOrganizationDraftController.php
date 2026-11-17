<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Organization;
use App\Models\OrganizationMember;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Phase 2: a non-submitted organization draft for a one-event mandate. */
class StudentOrganizationDraftController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasRole('student'), 403);
        $ready = Schema::hasTable('organization_mandates');
        $organizationIds = OrganizationMember::where('user_id', $request->user()->id)
            ->where('is_active', true)->pluck('organization_id');

        return view('dashboard.student-organization-drafts', [
            'ready' => $ready,
            'organizations' => Organization::where('is_active', true)->whereIn('id', $organizationIds)->orderBy('name')->get(),
            'facilities' => Facility::active()->orderBy('name')->get(),
            'drafts' => $ready ? Booking::with(['organization', 'facility', 'organizationMandate'])
                ->where('user_id', $request->user()->id)->where('applicant_type', 'organization')
                ->where('status', 'draft')->orderByDesc('created_at')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasRole('student') && $request->user()->account_status === 'active', 403);
        abort_unless(Schema::hasTable('organization_mandates'), 503);
        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'facility_id' => ['required', 'uuid', 'exists:facilities,id'],
            'event_name' => ['required', 'string', 'min:3', 'max:255'],
            'purpose' => ['required', 'string', 'min:5', 'max:1000'],
            'event_description' => ['nullable', 'string', 'max:2000'],
            'participant_count' => ['required', 'integer', 'min:1'],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);
        $organization = Organization::where('is_active', true)->findOrFail($data['organization_id']);
        $member = OrganizationMember::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)->where('is_active', true)->first();
        if (! $member) {
            throw ValidationException::withMessages(['organization_id' => 'Anda bukan anggota aktif organisasi ini.']);
        }
        $facility = Facility::active()->findOrFail($data['facility_id']);
        if ($data['participant_count'] > $facility->capacity) {
            throw ValidationException::withMessages(['participant_count' => 'Jumlah peserta melebihi kapasitas fasilitas.']);
        }
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $start = Carbon::createFromFormat('!Y-m-d H:i', $data['booking_date'].' '.$data['start_time'], $timezone);
        $end = Carbon::createFromFormat('!Y-m-d H:i', $data['booking_date'].' '.$data['end_time'], $timezone);
        if (! $start || ! $end || $start->isPast() || $end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages(['booking_date' => 'Jadwal draf harus berupa tanggal dan jam mendatang yang valid.']);
        }

        $booking = DB::transaction(function () use ($request, $data, $organization, $member, $start, $end): Booking {
            $booking = Booking::create([
                'booking_code' => 'DRF-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'user_id' => $request->user()->id, 'organization_id' => $organization->id,
                'facility_id' => $data['facility_id'], 'applicant_type' => 'organization',
                'event_name' => $data['event_name'], 'purpose' => $data['purpose'],
                'event_description' => $data['event_description'] ?? null,
                'participant_count' => $data['participant_count'],
                'start_at' => $start, 'end_at' => $end, 'status' => 'draft',
                'activity_context' => 'organization', 'price_amount' => 0,
                'organization_snapshot' => [
                    'name' => $organization->name, 'member_position' => $member->position,
                    'student_name' => $request->user()->name, 'nim' => $request->user()->login_id,
                ],
            ]);
            ActivityLog::create([
                'user_id' => $request->user()->id, 'action' => 'organization.booking.draft_created',
                'subject_type' => Booking::class, 'subject_id' => $booking->id,
                'description' => 'Draf mandat kegiatan '.$booking->booking_code.' dibuat; belum diajukan.',
                'ip_address' => $request->ip(), 'created_at' => now(),
            ]);

            return $booking;
        });

        return redirect()->route('student.organization-drafts.index')->with('status', 'Draf '.$booking->booking_code.' tersimpan. Jadwal belum dipesan. Berikan ID draf kepada BAU untuk verifikasi mandat kegiatan.');
    }
}
