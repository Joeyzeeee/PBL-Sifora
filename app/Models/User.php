<?php
namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @method bool hasRole(string|array $roles, string|null $guard = null)
 * @method bool hasAnyRole(string|array $roles, string|null $guard = null)
 * @method bool hasAllRoles(string|array $roles, string|null $guard = null)
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasUuids, HasRoles, Notifiable;
    protected $guard_name = 'web';
    protected $fillable = ['name','email','login_id','password','phone','account_status','must_change_password','email_verified_at'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','must_change_password'=>'boolean']; }

    public function sendPasswordResetNotification($token): void
    {
        $quota = \App\Support\EmailDeliveryGuard::authorizeAndReserveQuota(
            \App\Support\EmailDeliveryGuard::PURPOSE_AUTH_PASSWORD_RESET,
            $this->email,
            enforceCooldown: true,
            enforceRecipientRate: true,
        );
        if (! $quota['allowed']) {
            return;
        }

        \App\Support\EmailDeliveryGuard::withAuthorizedContext(
            \App\Support\EmailDeliveryGuard::PURPOSE_AUTH_PASSWORD_RESET,
            [$this->email],
            fn () => $this->notify(new \Illuminate\Auth\Notifications\ResetPassword($token))
        );
    }

    public function sendEmailVerificationNotification(): void
    {
        $quota = \App\Support\EmailDeliveryGuard::authorizeAndReserveQuota(
            \App\Support\EmailDeliveryGuard::PURPOSE_AUTH_EMAIL_VERIFICATION,
            $this->email,
            enforceCooldown: true,
            enforceRecipientRate: true,
        );
        if (! $quota['allowed']) {
            return;
        }

        \App\Support\EmailDeliveryGuard::withAuthorizedContext(
            \App\Support\EmailDeliveryGuard::PURPOSE_AUTH_EMAIL_VERIFICATION,
            [$this->email],
            fn () => $this->notify(new \Illuminate\Auth\Notifications\VerifyEmail)
        );
    }
    public function externalProfile(): HasOne { return $this->hasOne(ExternalProfile::class); }
    public function memberships(): HasMany { return $this->hasMany(OrganizationMember::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function advisedOrganizations(): HasMany { return $this->hasMany(Organization::class, 'advisor_user_id'); }
    public function organizationPositions(): HasMany { return $this->hasMany(OrganizationPosition::class); }
    public function receivedMandates(): HasMany { return $this->hasMany(OrganizationMandate::class, 'recipient_id'); }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->where('is_active', true);
    }

    public function isOrganizationLead(?string $organizationId = null): bool
    {
        $query = $this->memberships()
            ->where('is_active', true)
            ->whereIn('position', ['ketua', 'Ketua', 'penanggung jawab', 'Penanggung Jawab', 'PJ']);

        if ($organizationId) {
            $query->where('organization_id', $organizationId);
        }

        return $query->exists();
    }

    public function primaryRole(): ?string
    {
        return $this->roles->first()?->name;
    }

    public function getLeadershipTitle(): ?string
    {
        if (! $this->hasRole('leadership')) {
            return null;
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('organization_positions')) {
            return 'Pimpinan Kampus';
        }
        $authority = app(\App\Services\Booking\OrganizationApprovalService::class);
        $w2 = $authority->hasActiveAppointment($this, ['wadir_ii']);
        $w3 = $authority->hasActiveAppointment($this, ['wadir_iii']);

        if ($w2 && $w3) {
            return 'Wakil Direktur II & III';
        }
        if ($w2) {
            return 'Wakil Direktur II';
        }
        if ($w3) {
            return 'Wakil Direktur III';
        }
        return 'Pimpinan Kampus';
    }

    public function getStudentPositionTitle(): ?string
    {
        if (! $this->hasRole('student')) {
            return null;
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('organization_positions')) {
            return null;
        }
        $authority = app(\App\Services\Booking\OrganizationApprovalService::class);
        if ($authority->hasActiveAppointment($this, ['bem_president'])) {
            return 'Presiden BEM';
        }
        if ($authority->hasActiveAppointment($this, ['bem_vice_president'])) {
            return 'Wakil Presiden BEM';
        }
        return null;
    }

    public function getRoleDisplayName(): string
    {
        if ($this->hasRole('leadership') && ($title = $this->getLeadershipTitle())) {
            return $title;
        }
        if ($this->hasRole('student') && ($pos = $this->getStudentPositionTitle())) {
            return $pos;
        }

        return match ($this->primaryRole()) {
            'student' => 'Mahasiswa',
            'advisor' => 'Dosen Pembina',
            'bau' => 'Admin Sarpras (BAU)',
            'leadership' => 'Pimpinan Kampus',
            'external' => 'Mitra Eksternal',
            default => 'Pengguna',
        };
    }
}

