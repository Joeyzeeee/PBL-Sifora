<?php

// Console input adapter for two real PHP processes against the disposable cluster.
// No test input, credentials or hook is included in the release command.
use App\Console\Commands\BootstrapBauProductionAccount;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$marker = getenv('SIFORA_PROBE_CLUSTER');
if (! preg_match('/^sifora_regression_[a-f0-9]{32}$/D', $marker)
    || DB::connection()->getConfig('host') !== '127.0.0.1'
    || DB::selectOne("select current_setting('cluster_name') as marker")->marker !== $marker) {
    exit(10);
}
$command = new class extends BootstrapBauProductionAccount {
    private array $answers = ['Petugas Uji', 'LOCAL-BAU', 'local-bau@example.invalid', 'LOCAL-ONLY'];
    public function ask($question, $default = null) { return array_shift($this->answers); }
    public function confirm($question, $default = false) { return true; }
    public function secret($question, $fallback = true) {
        if ($fallback) { throw new LogicException('Visible fallback prohibited'); }
        return getenv('SIFORA_TEST_INITIAL_PASSWORD');
    }
};
$command->setLaravel($app);
$output = new BufferedOutput();
$status = $command->run(new ArrayInput([]), $output);
if (str_contains($output->fetch(), getenv('SIFORA_TEST_INITIAL_PASSWORD'))) { exit(11); }
exit($status);
