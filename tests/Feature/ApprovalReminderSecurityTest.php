<?php

namespace Tests\Feature;

use App\Jobs\SendApprovalReminderJob;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\User;
use App\Notifications\ApprovalReminder;
use App\Services\Booking\ApprovalRecipientResolver;
use App\Support\SystemRoles;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApprovalReminderSecurityTest extends TestCase
{
    use RefreshDatabase;

    // Serialized with the original P14 class at commit 9b7d942 (approvalId only).
    private const LEGACY_P14_JOB = 'TzozMjoiQXBwXEpvYnNcU2VuZEFwcHJvdmFsUmVtaW5kZXJKb2IiOjE6e3M6MTA6ImFwcHJvdmFsSWQiO3M6MzY6IjAwMDAwMDAwLTAwMDAtMDAwMC0wMDAwLTAwMDAwMDAwMDAwMSI7fQ==';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (SystemRoles::CORE as $role) {
            Role::findOrCreate($role, 'web');
        }
        Notification::fake();
        config(['sifora.email_recipient_mode' => 'dynamic']);
    }

    private function fixture(): array
    {
        $recipient = User::factory()->create([
            'name' => 'BAU Reminder Auditor',
            'email' => 'p141-reminder@example.test',
            'account_status' => 'active',
        ]);
        $recipient->assignRole('bau');
        $facility = Facility::factory()->create();
        $booking = Booking::create([
            'facility_id' => $facility->id, 'applicant_type' => 'external', 'user_id' => null,
            'booking_code' => 'P141-'.Str::upper(Str::random(10)),
            'event_name' => 'Audit Pengingat', 'purpose' => 'Fixture sintetis',
            'participant_count' => 10, 'start_at' => now()->addDays(7),
            'end_at' => now()->addDays(7)->addHours(2), 'status' => 'under_review',
        ]);
        $approval = BookingApproval::create([
            'booking_id' => $booking->id, 'role_name' => 'bau', 'step_order' => 1,
            'step_name' => 'Verifikasi BAU', 'status' => 'pending',
            'assigned_at' => now()->subDays(2), 'deadline_at' => now()->subHour(),
            'reminder_count' => 1,
        ]);

        return compact('recipient', 'booking', 'approval');
    }

    public function test_expired_and_payment_expired_bookings_never_receive_reminders(): void
    {
        ['booking' => $booking, 'approval' => $approval] = $this->fixture();
        foreach (['expired', 'payment_expired'] as $status) {
            $booking->update(['status' => $status]);
            (new SendApprovalReminderJob($approval->id))->handle(app(ApprovalRecipientResolver::class));
            $this->assertTrue(app(ApprovalRecipientResolver::class)->recipients($approval->fresh())->isEmpty());
            $this->artisan('sarana:maintenance')->assertExitCode(0);
            $this->assertSame(1, $approval->fresh()->reminder_count);
            Notification::assertNothingSent();
        }
    }

    public function test_missing_core_spatie_role_fails_closed_without_exception(): void
    {
        ['approval' => $approval] = $this->fixture();
        Role::findByName('bau', 'web')->delete();
        $this->assertFalse(Role::where('name', 'bau')->exists());
        (new SendApprovalReminderJob($approval->id))->handle(app(ApprovalRecipientResolver::class));
        Notification::assertNothingSent();
    }

    public function test_deduplication_is_scoped_to_attempt_and_recipient(): void
    {
        ['recipient' => $recipient, 'approval' => $approval] = $this->fixture();
        $job = new SendApprovalReminderJob($approval->id);
        $job->handle(app(ApprovalRecipientResolver::class));
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertSentTo($recipient, ApprovalReminder::class, 1);

        $approval->update(['reminder_count' => 2, 'last_reminded_at' => now()->subHours(25)]);
        $job->handle(app(ApprovalRecipientResolver::class));
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertSentTo($recipient, ApprovalReminder::class, 2);
    }

    public function test_original_p14_serialized_job_uses_current_authorization_without_attempt_metadata(): void
    {
        ['recipient' => $recipient, 'booking' => $booking, 'approval' => $approval] = $this->fixture();
        $serialized = base64_decode(self::LEGACY_P14_JOB, true);
        $this->assertIsString($serialized);
        $this->assertStringNotContainsString('attempt', $serialized);
        $serialized = str_replace('00000000-0000-0000-0000-000000000001', $approval->id, $serialized);
        $legacy = unserialize($serialized, ['allowed_classes' => [SendApprovalReminderJob::class]]);
        $this->assertInstanceOf(SendApprovalReminderJob::class, $legacy);
        $this->assertSame($approval->id, $legacy->approvalId);
        app()->call([$legacy, 'handle']);
        Notification::assertSentTo($recipient, ApprovalReminder::class, 1);

        $booking->update(['status' => 'expired']);
        app()->call([$legacy, 'handle']);
        Notification::assertSentTo($recipient, ApprovalReminder::class, 1);
    }

    public function test_cache_lock_failure_blocks_reminder_before_transport(): void
    {
        ['approval' => $approval] = $this->fixture();
        $previous = config('cache.default');
        $store = new class extends ArrayStore
        {
            public function lock($name, $seconds = 0, $owner = null)
            {
                throw new \RuntimeException('Synthetic lock failure');
            }
        };
        Cache::extend('p141_failing_lock', static fn () => new Repository($store));
        config(['cache.stores.p141_failing_lock' => ['driver' => 'p141_failing_lock'],
            'cache.default' => 'p141_failing_lock']);
        Cache::forgetDriver('p141_failing_lock');
        Cache::setDefaultDriver('p141_failing_lock');
        try {
            try {
                (new SendApprovalReminderJob($approval->id))->handle(app(ApprovalRecipientResolver::class));
                $this->fail('Unavailable delivery lock must retry without sending.');
            } catch (\RuntimeException $exception) {
                $this->assertSame('Synthetic lock failure', $exception->getMessage());
            }
            Notification::assertNothingSent();
        } finally {
            config(['cache.default' => $previous]);
            Cache::setDefaultDriver($previous);
        }
    }

    public function test_dedup_cache_write_failure_blocks_before_transport(): void
    {
        ['recipient' => $recipient, 'approval' => $approval] = $this->fixture();
        $previous = config('cache.default');
        $store = new class extends ArrayStore
        {
            public function put($key, $value, $seconds)
            {
                return str_contains($key, 'sifora:approval_reminder_sent:')
                    ? false : parent::put($key, $value, $seconds);
            }
        };
        Cache::extend('p141_failing_dedup_write', static fn () => new Repository($store));
        config(['cache.stores.p141_failing_dedup_write' => ['driver' => 'p141_failing_dedup_write'],
            'cache.default' => 'p141_failing_dedup_write']);
        Cache::forgetDriver('p141_failing_dedup_write');
        Cache::setDefaultDriver('p141_failing_dedup_write');
        Log::spy();
        try {
            (new SendApprovalReminderJob($approval->id))->handle(app(ApprovalRecipientResolver::class));
            Notification::assertNotSentTo($recipient, ApprovalReminder::class);
            $this->assertFalse(Cache::has("sifora:approval_reminder_sent:{$approval->id}:1:{$recipient->id}"));
            Log::shouldHaveReceived('warning')->with(
                'Approval reminder blocked because deduplication is unavailable.',
                \Mockery::on(fn (array $context) => ($context['outcome'] ?? null) === 'blocked')
            )->once();
        } finally {
            config(['cache.default' => $previous]);
            Cache::setDefaultDriver($previous);
        }
    }

    public function test_post_acceptance_cache_write_failure_remains_uncertain_without_immediate_duplicate(): void
    {
        ['recipient' => $recipient, 'approval' => $approval] = $this->fixture();
        $previous = config('cache.default');
        $store = new class extends ArrayStore
        {
            private array $dedupWrites = [];

            public function put($key, $value, $seconds)
            {
                if (str_contains($key, 'sifora:approval_reminder_sent:')) {
                    $this->dedupWrites[$key] = ($this->dedupWrites[$key] ?? 0) + 1;
                    if ($this->dedupWrites[$key] === 2) {
                        return false;
                    }
                }

                return parent::put($key, $value, $seconds);
            }
        };
        Cache::extend('p141_failing_final_write', static fn () => new Repository($store));
        config(['cache.stores.p141_failing_final_write' => ['driver' => 'p141_failing_final_write'],
            'cache.default' => 'p141_failing_final_write']);
        Cache::forgetDriver('p141_failing_final_write');
        Cache::setDefaultDriver('p141_failing_final_write');
        Log::spy();
        try {
            $job = new SendApprovalReminderJob($approval->id);
            $job->handle(app(ApprovalRecipientResolver::class));
            $job->handle(app(ApprovalRecipientResolver::class));
            Notification::assertSentTo($recipient, ApprovalReminder::class, 1);
            $this->assertSame('sending',
                Cache::get("sifora:approval_reminder_sent:{$approval->id}:1:{$recipient->id}"));
            Log::shouldHaveReceived('warning')->with(
                'Approval reminder accepted but deduplication was not recorded.',
                \Mockery::on(fn (array $context) => ($context['outcome'] ?? null) === 'uncertain')
            )->once();
        } finally {
            config(['cache.default' => $previous]);
            Cache::setDefaultDriver($previous);
        }
    }
}
