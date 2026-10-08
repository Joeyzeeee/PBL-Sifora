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

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasUuids, HasRoles, Notifiable;
    protected $guard_name = 'web';
    protected $fillable = ['name','email','login_id','password','phone','account_status','must_change_password','email_verified_at'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','must_change_password'=>'boolean']; }
    public function externalProfile(): HasOne { return $this->hasOne(ExternalProfile::class); }
    public function memberships(): HasMany { return $this->hasMany(OrganizationMember::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
}
