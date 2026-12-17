<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\OrganizationTerm;
use App\Models\User;
use App\Services\Booking\OrganizationAuthorityLock;
use App\Support\SystemRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationAuthorityController extends Controller
{
    private const ORGANIZATION_POSITIONS = ['chair', 'vice_chair', 'advisor'];
    private const CAMPUS_POSITIONS = ['bem_president', 'bem_vice_president', 'wadir_iii', 'wadir_ii'];

    public function index(Request $request)
    {
        $ready = Schema::hasTable('organization_mandates');
        $organizations = Organization::where('is_active', true)->orderBy('name')->get();
        $selectedOrganization = $organizations->firstWhere('id', $request->query('organization_id'));
        $tabs = ['summary', 'terms', 'positions', 'mandates'];
        $requestedTab = old('authority_tab', $request->query('tab', 'summary'));
        $activeTab = in_array($requestedTab, $tabs, true) ? $requestedTab : 'summary';
        $terms = $ready ? OrganizationTerm::with('organization')->orderByDesc('starts_on')->get() : collect();
        $positions = $ready ? OrganizationPosition::with(['user', 'organization', 'term'])->orderByDesc('created_at')->limit(100)->get() : collect();
        $mandates = $ready ? OrganizationMandate::with(['recipient', 'organization', 'term'])->orderByDesc('created_at')->limit(100)->get() : collect();
        $authority = app(\App\Services\Booking\OrganizationAuthorityService::class);
        $now = now();
        $currentPositions = $ready ? OrganizationPosition::with(['user', 'organization', 'term'])
            ->whereNull('revoked_at')->whereDate('starts_on', '<=', $now->toDateString())
            ->whereDate('ends_on', '>=', $now->toDateString())->get() : collect();
        $currentMandates = $ready && $selectedOrganization ? OrganizationMandate::with(['recipient', 'booking'])
            ->where('organization_id', $selectedOrganization->id)->where('status', 'verified')
            ->whereNull('revoked_at')->whereDate('starts_on', '<=', $now->toDateString())
            ->whereDate('ends_on', '>=', $now->toDateString())->get() : collect();
        $positionStatuses = $positions->mapWithKeys(fn ($position) => [
            $position->id => $authority->positionStatus($position, $now),
        ]);
        $activePositions = $currentPositions->filter(fn ($position) =>
            $authority->positionStatus($position, $now) === 'active');
        $readiness = $selectedOrganization ? [
            'Ketua Umum organisasi' => $activePositions->contains(fn ($position) => $position->organization_id === $selectedOrganization->id && $position->position === 'chair'),
            'Wakil Ketua Umum (pengganti saat Ketua mengajukan)' => $activePositions->contains(fn ($position) => $position->organization_id === $selectedOrganization->id && $position->position === 'vice_chair'),
            'Dosen Pembina organisasi' => $activePositions->contains(fn ($position) => $position->organization_id === $selectedOrganization->id && $position->position === 'advisor'),
            'Presiden BEM (kampus)' => $activePositions->contains(fn ($position) => $position->organization_id === null && $position->position === 'bem_president'),
            'Wakil Presiden BEM (pengganti saat Presiden mengajukan)' => $activePositions->contains(fn ($position) => $position->organization_id === null && $position->position === 'bem_vice_president'),
            'Wakil Direktur III (kampus)' => $activePositions->contains(fn ($position) => $position->organization_id === null && $position->position === 'wadir_iii'),
            'Admin BAU aktif' => SystemRoles::activeUsersWithRole('bau')->isNotEmpty(),
            'Mandat mahasiswa terverifikasi' => $currentMandates->contains(fn ($mandate) => $mandate->recipient
                && $authority->validMandate($mandate->recipient, $selectedOrganization->id, $mandate->booking, $now)?->id === $mandate->id),
        ] : [];

        return view('admin.organizations.authorities', [
            'ready' => $ready,
            'organizations' => $organizations,
            'selectedOrganization' => $selectedOrganization,
            'activeTab' => $activeTab,
            'readiness' => $readiness,
            'activePositions' => $activePositions,
            'positionStatuses' => $positionStatuses,
            'students' => SystemRoles::activeUsersWithRole('student'),
            'advisors' => SystemRoles::activeUsersWithRole('advisor'),
            'leaders' => SystemRoles::activeUsersWithRole('leadership'),
            'terms' => $terms,
            'positions' => $positions,
            'mandates' => $mandates,
            'drafts' => $ready ? Booking::with(['user', 'organization'])->where('applicant_type', 'organization')
                ->where('status', 'draft')->whereDoesntHave('organizationMandate')
                ->orderByDesc('created_at')->limit(100)->get() : collect(),
        ]);
    }

    public function storeTerm(Request $request)
    {
        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'label' => ['required', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);
        $organization = Organization::where('is_active', true)->findOrFail($data['organization_id']);

        DB::transaction(function () use ($data, $organization, $request): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            if (OrganizationTerm::where('organization_id', $organization->id)->where('is_active', true)
                ->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Periode aktif lain sudah mencakup rentang tanggal ini.']);
            }
            $term = OrganizationTerm::create($data + ['is_active' => true]);
            $this->audit($request, 'organization.term.created', $term->id, $organization->name.' / '.$term->label);
        });

        return back()->with('status', 'Periode organisasi tercatat.');
    }

    public function storePosition(Request $request)
    {
        $data = $request->validate([
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'organization_term_id' => ['nullable', 'uuid', 'exists:organization_terms,id'],
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'position' => ['required', Rule::in([...self::ORGANIZATION_POSITIONS, ...self::CAMPUS_POSITIONS])],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);
        $scoped = in_array($data['position'], self::ORGANIZATION_POSITIONS, true);
        if ($scoped !== ! empty($data['organization_id'])) {
            throw ValidationException::withMessages(['organization_id' => 'Jabatan organisasi memerlukan organisasi; jabatan kampus tidak boleh terikat organisasi.']);
        }
        $user = User::where('account_status', 'active')->findOrFail($data['user_id']);
        $role = match ($data['position']) {
            'advisor' => 'advisor',
            'wadir_iii', 'wadir_ii' => 'leadership',
            default => 'student',
        };
        if (! $user->hasRole($role)) {
            throw ValidationException::withMessages(['user_id' => 'Akun tidak memiliki role yang sesuai dengan jabatan.']);
        }
        if ($scoped && $role === 'student' && ! OrganizationMember::where('organization_id', $data['organization_id'])->where('user_id', $user->id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'Ketua atau wakil harus merupakan anggota organisasi aktif.']);
        }
        if ($scoped && ! Organization::whereKey($data['organization_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['organization_id' => 'Organisasi tidak aktif.']);
        }
        if (! empty($data['organization_term_id'])) {
            $term = OrganizationTerm::findOrFail($data['organization_term_id']);
            if (! $scoped || $term->organization_id !== $data['organization_id'] || ! $term->is_active
                || $data['starts_on'] < $term->starts_on->toDateString() || $data['ends_on'] > $term->ends_on->toDateString()) {
                throw ValidationException::withMessages(['organization_term_id' => 'Periode jabatan harus berada dalam periode organisasi yang aktif.']);
            }
        }
        DB::transaction(function () use ($data, $request, $role, $scoped): void {
            app(OrganizationAuthorityLock::class)->acquire([$data['user_id']], [$data['organization_id'] ?? null]);
            $currentUser = User::findOrFail($data['user_id']);
            if ($currentUser->account_status !== 'active' || ! $currentUser->hasRole($role)
                || ($scoped && ! Organization::whereKey($data['organization_id'])->where('is_active', true)->exists())
                || ($scoped && $role === 'student' && ! OrganizationMember::where('organization_id', $data['organization_id'])
                    ->where('user_id', $currentUser->id)->where('is_active', true)->exists())) {
                throw ValidationException::withMessages(['user_id' => 'Kewenangan atau keanggotaan berubah. Periksa ulang penugasan.']);
            }
            if (! empty($data['organization_term_id'])) {
                $term = OrganizationTerm::findOrFail($data['organization_term_id']);
                if (! $term->is_active || $term->organization_id !== $data['organization_id']
                    || $data['starts_on'] < $term->starts_on->toDateString()
                    || $data['ends_on'] > $term->ends_on->toDateString()) {
                    throw ValidationException::withMessages(['organization_term_id' => 'Periode penugasan berubah. Periksa ulang.']);
                }
            }
            $position = OrganizationPosition::create($data + ['recorded_by' => $request->user()->id]);
            $this->audit($request, 'organization.position.created', $position->id, $position->position.' / '.$position->user_id);
        });

        return back()->with('status', 'Penugasan jabatan tercatat.');
    }

    public function closeTerm(Request $request, OrganizationTerm $term)
    {
        DB::transaction(function () use ($request, $term): void {
            app(OrganizationAuthorityLock::class)->acquire([], [$term->organization_id]);
            $term = OrganizationTerm::whereKey($term->id)->lockForUpdate()->firstOrFail();
            if ($term->is_active) {
                $term->update(['is_active' => false]);
                $this->audit($request, 'organization.term.closed', $term->id, $term->organization_id.' / '.$term->label);
            }
        });

        return back()->with('status', 'Periode ditutup. Jabatan dan mandat yang terikat tidak lagi berlaku.');
    }

    public function revokePosition(Request $request, OrganizationPosition $position)
    {
        DB::transaction(function () use ($request, $position): void {
            app(OrganizationAuthorityLock::class)->acquire([$position->user_id], [$position->organization_id]);
            $position = OrganizationPosition::whereKey($position->id)->lockForUpdate()->firstOrFail();
            if (! $position->revoked_at) {
                $position->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id]);
                $this->audit($request, 'organization.position.revoked', $position->id, $position->position);
            }
        });

        return back()->with('status', 'Penugasan jabatan dicabut.');
    }

    public function storeMandate(Request $request)
    {
        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'organization_term_id' => ['nullable', 'uuid', 'exists:organization_terms,id'],
            'recipient_id' => ['required', 'uuid', 'exists:users,id'],
            'booking_id' => ['nullable', 'uuid', 'exists:bookings,id'],
            'kind' => ['required', Rule::in(['period', 'event'])],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'basis' => ['required', 'string', 'max:2000'],
        ]);
        $student = User::role('student')->where('account_status', 'active')->find($data['recipient_id']);
        if (! $student || ! Organization::whereKey($data['organization_id'])->where('is_active', true)->exists()
            || ! OrganizationMember::where('organization_id', $data['organization_id'])->where('user_id', $student->id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['recipient_id' => 'Pilih anggota mahasiswa aktif pada organisasi aktif.']);
        }
        if (($data['kind'] === 'event') !== ! empty($data['booking_id'])) {
            throw ValidationException::withMessages(['booking_id' => 'Mandat khusus kegiatan harus terikat ke satu draf; mandat periode tidak memakai draf.']);
        }
        if ($data['kind'] === 'event') {
            $draft = Booking::findOrFail($data['booking_id']);
            if ($draft->status !== 'draft' || $draft->applicant_type !== 'organization'
                || $draft->organization_id !== $data['organization_id'] || $draft->user_id !== $student->id) {
                throw ValidationException::withMessages(['booking_id' => 'Draf harus milik penerima mandat dan organisasi yang sama.']);
            }
            if (OrganizationMandate::where('booking_id', $draft->id)->exists()) {
                throw ValidationException::withMessages(['booking_id' => 'Draf ini sudah pernah diikat ke mandat kegiatan.']);
            }
        }
        if (! empty($data['organization_term_id'])) {
            $term = OrganizationTerm::findOrFail($data['organization_term_id']);
            if ($term->organization_id !== $data['organization_id'] || ! $term->is_active
                || $data['starts_on'] < $term->starts_on->toDateString() || $data['ends_on'] > $term->ends_on->toDateString()) {
                throw ValidationException::withMessages(['organization_term_id' => 'Masa mandat harus berada dalam periode organisasi aktif.']);
            }
        }
        DB::transaction(function () use ($data, $request): void {
            $mandate = OrganizationMandate::create($data + [
                'status' => 'verified', 'verified_by' => $request->user()->id, 'verified_at' => now(),
            ]);
            $this->audit($request, 'organization.mandate.verified', $mandate->id, $mandate->kind.' / '.$mandate->recipient_id);
        });

        return back()->with('status', 'Mandat terverifikasi dan tercatat.');
    }

    public function revokeMandate(Request $request, OrganizationMandate $mandate)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $mandate, $data): void {
            $mandate = OrganizationMandate::whereKey($mandate->id)->lockForUpdate()->firstOrFail();
            if (! $mandate->revoked_at) {
                $mandate->update(['status' => 'revoked', 'revoked_at' => now(), 'revoked_by' => $request->user()->id, 'revocation_reason' => $data['reason']]);
                $this->audit($request, 'organization.mandate.revoked', $mandate->id, $data['reason']);
            }
        });

        return back()->with('status', 'Mandat dicabut.');
    }

    private function audit(Request $request, string $action, string $id, string $description): void
    {
        $subjectType = match (true) {
            str_starts_with($action, 'organization.term.') => OrganizationTerm::class,
            str_starts_with($action, 'organization.position.') => OrganizationPosition::class,
            default => OrganizationMandate::class,
        };
        ActivityLog::create([
            'user_id' => $request->user()->id, 'action' => $action,
            'subject_type' => $subjectType, 'subject_id' => $id,
            'description' => $description, 'ip_address' => $request->ip(), 'created_at' => now(),
        ]);
    }
}
