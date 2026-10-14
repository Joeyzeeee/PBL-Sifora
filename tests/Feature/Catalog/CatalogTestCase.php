<?php

namespace Tests\Feature\Catalog;

use App\Models\Facility;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * Dasar test katalog publik. Skema proyek khusus PostgreSQL (pgcrypto,
 * gen_random_uuid), jadi test ini butuh database PostgreSQL LOKAL.
 * RefreshDatabase menjalankan migrate:fresh: penjaga di bawah menolak
 * koneksi pgsql yang bukan lokal supaya Supabase tidak pernah terhapus.
 */
abstract class CatalogTestCase extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $config = config('database.connections.'.config('database.default'));
        $driver = $config['driver'] ?? null;
        $host = $config['host'] ?? null;

        if ($driver !== 'pgsql') {
            $this->markTestSkipped('Test katalog membutuhkan PostgreSQL lokal (skema proyek memakai pgcrypto/gen_random_uuid). Lihat catatan PR.');
        }

        if (! in_array($host, ['127.0.0.1', 'localhost', '::1', 'host.docker.internal'], true)) {
            throw new RuntimeException('Ditolak: test tidak boleh menjalankan migrate:fresh pada host "'.$host.'". Gunakan database PostgreSQL lokal.');
        }
    }

    /** Waktu pada hari uji (3 hari ke depan, zona waktu aplikasi). */
    protected function at(int $hour, int $minute = 0): Carbon
    {
        return Carbon::now(config('app.timezone'))->addDays(3)->setTime($hour, $minute)->startOfMinute();
    }

    protected function testDate(): string
    {
        return $this->at(0)->format('Y-m-d');
    }

    protected function makeBooking(Facility $facility, string $status, Carbon $start, Carbon $end, array $extra = []): string
    {
        $user = User::factory()->create();
        $id = (string) Str::uuid();

        DB::table('bookings')->insert(array_merge([
            'id' => $id,
            'booking_code' => 'BK-'.Str::upper(Str::random(10)),
            'user_id' => $user->getKey(),
            'facility_id' => $facility->getKey(),
            'applicant_type' => 'student',
            'event_name' => 'Kegiatan Pribadi Rahasia',
            'start_at' => $start->toIso8601String(),
            'end_at' => $end->toIso8601String(),
            'status' => $status,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ], $extra));

        return $id;
    }

    protected function makeBlock(Facility $facility, Carbon $start, Carbon $end, string $reason = 'Alasan Pemblokiran Internal'): string
    {
        $id = (string) Str::uuid();

        DB::table('facility_blocks')->insert([
            'id' => $id,
            'facility_id' => $facility->getKey(),
            'start_at' => $start->toIso8601String(),
            'end_at' => $end->toIso8601String(),
            'reason' => $reason,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]);

        return $id;
    }
}