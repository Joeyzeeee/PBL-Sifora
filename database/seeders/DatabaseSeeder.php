<?php
namespace Database\Seeders;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\ExternalProfile;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if(! app()->environment(['local','testing'])) { $this->command?->warn('Demo seeder hanya untuk local/testing.'); return; }
        foreach(['student','advisor','bau','leadership','external'] as $name) Role::findOrCreate($name,'web');
        $category=FacilityCategory::firstOrCreate(['name'=>'Ruang Serbaguna'],['description'=>'Ruang untuk kegiatan akademik dan kemahasiswaan.']);
        $facility=Facility::firstOrCreate(['code'=>'DEMO-AULA-01'],['facility_category_id'=>$category->id,'name'=>'Aula Demo Kampus','description'=>'Fasilitas contoh untuk pengembangan dan pengujian.','location'=>'Kampus Utama','capacity'=>250,'rental_price'=>1000000,'allow_external'=>true,'requires_payment'=>true,'status'=>'available','opening_time'=>'08:00','closing_time'=>'20:00','terms'=>'Jaga kebersihan dan patuhi tata tertib.']);
        $accounts=['student'=>'DEMO-STUDENT-001','advisor'=>'DEMO-ADVISOR-001','bau'=>'DEMO-BAU-001','leadership'=>'DEMO-LEADER-001'];
        foreach($accounts as $role=>$loginId){$user=User::firstOrCreate(['login_id'=>$loginId],['name'=>ucfirst($role).' Demo','password'=>Str::password(32),'account_status'=>'inactive','must_change_password'=>true]);$user->assignRole($role);}
        $external=User::firstOrCreate(['email'=>'external-demo@example.test'],['name'=>'Mitra Eksternal Demo','password'=>Str::password(32),'account_status'=>'inactive','must_change_password'=>false]);
        $external->assignRole('external');
        ExternalProfile::firstOrCreate(['user_id'=>$external->id],['identity_type'=>'other','identity_number'=>'DEMO-ONLY','institution_name'=>'Instansi Demo']);
        $org=Organization::firstOrCreate(['name'=>'Organisasi Demo'],['type'=>'student_organization','advisor_user_id'=>User::where('login_id','DEMO-ADVISOR-001')->value('id'),'is_active'=>true]);
        OrganizationMember::updateOrCreate(['organization_id'=>$org->id,'user_id'=>User::where('login_id','DEMO-STUDENT-001')->value('id')],['position'=>'ketua','is_active'=>true]);
        foreach(['student'=>['bau','leadership'],'organization'=>['advisor','bau','leadership'],'external'=>['bau','leadership']] as $type=>$steps){$workflow=DB::table('approval_workflows')->where('name','Demo '.$type)->first();if(!$workflow){$id=(string)Str::uuid();DB::table('approval_workflows')->insert(['id'=>$id,'name'=>'Demo '.$type,'applicant_type'=>$type,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);foreach($steps as $i=>$role)DB::table('approval_workflow_steps')->insert(['id'=>(string)Str::uuid(),'approval_workflow_id'=>$id,'step_order'=>$i+1,'role_name'=>$role,'step_name'=>ucfirst($role),'deadline_hours'=>48,'is_required'=>true,'created_at'=>now(),'updated_at'=>now()]);}}
    }
}
