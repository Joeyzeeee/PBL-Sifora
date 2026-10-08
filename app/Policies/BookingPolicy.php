<?php
namespace App\Policies;
use App\Models\Booking;
use App\Models\OrganizationMember;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user,Booking $booking): bool
    {
        if($booking->user_id===$user->id || $user->hasRole('bau')) return true;
        if($user->hasRole('leadership')) return $booking->approvals()->where('role_name','leadership')->exists();
        if($user->hasRole('advisor')) return $booking->organization?->advisor_user_id===$user->id;
        return $user->hasRole('student') && $booking->organization_id && OrganizationMember::where('organization_id',$booking->organization_id)->where('user_id',$user->id)->where('is_active',true)->whereIn('position',['ketua','Ketua','penanggung jawab','Penanggung Jawab','PJ'])->exists();
    }
    public function downloadPermit(User $user,Booking $booking): bool { return $this->view($user,$booking); }
}
