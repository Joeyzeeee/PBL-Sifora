<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\FacilityCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FacilityCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $category = FacilityCategory::firstOrCreate(
            ['name' => 'Gedung & Aula'],
            ['id' => (string) Str::uuid()]
        );

        $grahaCode = (string) (config('sifora.graha_facility_code') ?: 'GRH-01');

        $facility = Facility::firstOrCreate(
            ['code' => $grahaCode],
            [
                'id' => (string) Str::uuid(),
                'facility_category_id' => $category->id,
                'name' => 'Graha Polinema',
                'description' => 'Gedung serbaguna utama Politeknik Negeri Malang untuk kegiatan akbar, seminar, wisuda, dan penyewaan pihak eksternal.',
                'location' => 'Kampus Utama Politeknik Negeri Malang',
                'capacity' => 4000,
                'status' => Facility::STATUS_ACTIVE,
                'opening_time' => '07:00:00',
                'closing_time' => '22:00:00',
                'allow_external' => true,
                'requires_payment' => true,
                'rental_price' => 15000000,
                'handover_minutes' => 30,
                'maintenance_duration_minutes' => 60,
                'terms' => 'Pengguna wajib mematuhi tata tertib, menjaga kebersihan, fasilitas sarana prasarana, serta keselamatan di lingkungan Graha Polinema.',
            ]
        );

        // Menyiapkan tarif harian resmi Graha jika user BAU dan Pimpinan tersedia
        $bauUser = \App\Models\User::role('bau')->first();
        $leaderUser = \App\Models\User::role('leadership')->first() ?? $bauUser;

        if ($bauUser) {
            \App\Models\FacilityDailyRate::firstOrCreate(
                [
                    'facility_id' => $facility->id,
                    'status' => 'approved',
                ],
                [
                    'daily_amount' => 15000000,
                    'effective_date' => now()->subDay()->toDateString(),
                    'proposed_by' => $bauUser->id,
                    'approved_by' => $leaderUser?->id,
                    'approved_at' => now(),
                    'note' => 'SK Direktur Politeknik Negeri Malang tentang Tarif Resmi Penyewaan Graha Polinema.',
                ]
            );
        }
    }
}
