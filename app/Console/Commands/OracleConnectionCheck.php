<?php

namespace App\Console\Commands;

use App\Services\Oracle\OracleConnectionService;
use Illuminate\Console\Command;
use Throwable;

class OracleConnectionCheck extends Command
{
    protected $signature = 'oracle:check';

    protected $description = 'Test Oracle database connection and report 23ai capabilities';

    public function handle(OracleConnectionService $oracle): int
    {
        $this->info('Checking Oracle prerequisites...');

        if (! extension_loaded('oci8')) {
            $this->error('PHP oci8 extension is NOT loaded. Enable it in php.ini.');

            return self::FAILURE;
        }

        $this->line('  <fg=green>✓</> oci8 extension loaded ('.phpversion('oci8').')');

        $tnsAdmin = env('TNS_ADMIN', getenv('TNS_ADMIN') ?: '(not set)');
        $this->line("  TNS_ADMIN = {$tnsAdmin}");

        $this->info('Connecting to Oracle...');

        try {
            $result = $oracle->verify();
            $this->line('  <fg=green>✓</> Connected');
            $this->line("  Version : {$result['version']}");
            $this->line('  23ai    : '.($result['is_23ai'] ? '<fg=green>yes</>' : '<fg=yellow>no</>'));
        } catch (Throwable $e) {
            $this->error('Connection failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Checking VECTOR type support...');

        try {
            $supported = $oracle->supportsVectorType();
            $this->line('  VECTOR type: '.($supported ? '<fg=green>supported</>' : '<fg=yellow>not found</>'));
        } catch (Throwable $e) {
            $this->warn('Could not check VECTOR type: '.$e->getMessage());
        }

        $this->info('All checks complete.');

        return self::SUCCESS;
    }
}
