<?php

namespace App\Console\Commands;

use App\Support\StagingDemoMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class GenerateStagingDemoLink extends Command
{
    protected $signature = 'sifora:staging-demo-link {--minutes=60 : Masa berlaku signed link (5-240 menit)}';

    protected $description = 'Membuat signed link sementara untuk penguji alur tamu Midtrans Sandbox di staging';

    public function handle(StagingDemoMode $demo): int
    {
        try {
            $demo->assertSafe();
        } catch (\RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $minutes = filter_var($this->option('minutes'), FILTER_VALIDATE_INT);
        if ($minutes === false || $minutes < 5 || $minutes > 240) {
            $this->error('Opsi --minutes harus berupa angka 5 sampai 240.');

            return self::FAILURE;
        }

        $this->warn(StagingDemoMode::LABEL);
        $this->line(URL::temporarySignedRoute('staging.demo.access', now()->addMinutes($minutes)));

        return self::SUCCESS;
    }
}
