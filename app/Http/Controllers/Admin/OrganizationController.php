<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Booking\OrganizationAuthorityLock;
use App\Support\SystemRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    public function index()
    {
        return view('admin.organizations.index', [
            'organizations' => Organization::with(['advisor', 'members.user'])->orderBy('name')->get(),
            'advisors' => SystemRoles::activeUsersWithRole('advisor'),
            'students' => SystemRoles::activeUsersWithRole('student'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedOrganization($request);
        DB::transaction(function () use ($request, $data): void {
            $organization = Organization::create($data);
            $this->recordChange($request, $organization, 'organization.created');
        });

        return back()->with('status', 'Organisasi berhasil ditambahkan.');
    }

    public function update(Request $request, Organization $organization)
    {
        $data = $this->validatedOrganization($request);
        DB::transaction(function () use ($request, $organization, $data): void {
            app(OrganizationAuthorityLock::class)->acquire([], [$organization->id]);
            $organization = Organization::findOrFail($organization->id);
            $organization->update($data);
            $this->recordChange($request, $organization, 'organization.updated');
        });

        return back()->with('status', 'Organisasi berhasil diperbarui.');
    }

    public function storeMember(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'position' => ['required', 'string', 'max:100'],
        ]);
        $student = User::role('student')->where('account_status', 'active')->find($data['user_id']);
        if (! $student) {
            throw ValidationException::withMessages(['user_id' => 'Pilih mahasiswa aktif.']);
        }

        DB::transaction(function () use ($organization, $student, $data, $request): void {
            app(OrganizationAuthorityLock::class)->acquire([$student->id], [$organization->id]);
            abort_unless(User::whereKey($student->id)->where('account_status', 'active')->exists()
                && User::findOrFail($student->id)->hasRole('student'), 409);
            $member = OrganizationMember::where('organization_id', $organization->id)
                ->where('user_id', $student->id)->where('is_active', true)->lockForUpdate()->first();
            if ($member && $member->position === $data['position']) {
                return;
            }
            if ($member) {
                $member->update(['is_active' => false, ...(Schema::hasColumn('organization_members', 'ended_at') ? ['ended_at' => now()] : [])]);
            }
            $created = OrganizationMember::create([
                    'organization_id' => $organization->id, 'user_id' => $student->id,
                    'position' => $data['position'], 'is_active' => true,
                    ...(Schema::hasColumn('organization_members', 'joined_at') ? ['joined_at' => now()] : []),
            ]);
            ActivityLog::create([
                'user_id' => $request->user()->id, 'action' => 'organization.member.assigned',
                'subject_type' => OrganizationMember::class, 'subject_id' => $created->id,
                'description' => $organization->name.' / '.$student->id.' / '.$data['position'],
                'ip_address' => $request->ip(), 'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Keanggotaan berhasil disimpan.');
    }

    public function deactivateMember(Request $request, Organization $organization, OrganizationMember $member)
    {
        abort_unless($member->organization_id === $organization->id, 404);
        DB::transaction(function () use ($member, $request): void {
            app(OrganizationAuthorityLock::class)->acquire([$member->user_id], [$member->organization_id]);
            $member = OrganizationMember::whereKey($member->id)->lockForUpdate()->firstOrFail();
            if ($member->is_active) {
                $member->update(['is_active' => false, ...(Schema::hasColumn('organization_members', 'ended_at') ? ['ended_at' => now()] : [])]);
                ActivityLog::create([
                    'user_id' => $request->user()->id, 'action' => 'organization.member.deactivated',
                    'subject_type' => OrganizationMember::class, 'subject_id' => $member->id,
                    'description' => $member->organization_id.' / '.$member->user_id.' / '.$member->position,
                    'ip_address' => $request->ip(), 'created_at' => now(),
                ]);
            }
        });

        return back()->with('status', 'Keanggotaan dinonaktifkan.');
    }

    private function recordChange(Request $request, Organization $organization, string $action): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id, 'action' => $action,
            'subject_type' => Organization::class, 'subject_id' => $organization->id,
            'description' => $organization->is_active ? 'Status organisasi: aktif.' : 'Status organisasi: tidak aktif.',
            'ip_address' => $request->ip(),
        ]);
    }

    private function validatedOrganization(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abbreviation' => ['nullable', 'string', 'max:40'],
            'type' => ['required', Rule::in(['student_organization', 'student_activity_unit'])],
            'advisor_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'is_active' => ['required', 'boolean'],
        ]);
        if (! empty($data['advisor_user_id']) && ! User::role('advisor')
            ->where('account_status', 'active')->whereKey($data['advisor_user_id'])->exists()) {
            throw ValidationException::withMessages(['advisor_user_id' => 'Pilih dosen pembina aktif.']);
        }

        return $data;
    }
}
