<?php

namespace App\Console\Commands;

use App\Services\Oracle\OracleConnectionService;
use App\Services\Oracle\SelectAiService;
use Illuminate\Console\Command;
use Throwable;

class OracleAiSetup extends Command
{
    protected $signature = 'oracle:setup-ai
                            {--profile=default : Name for the Select AI profile}
                            {--credential= : Name of the OCI credential in the database}
                            {--tables=* : Tables to expose to Select AI (optional)}';

    protected $description = 'Configure Oracle 23ai AI features (Select AI profile, DBMS_CLOUD_AI)';

    public function handle(OracleConnectionService $oracle, SelectAiService $selectAi): int
    {
        $this->info('Verifying Oracle 23ai connection...');

        try {
            $result = $oracle->verify();

            if (! $result['is_23ai']) {
                $this->error('Oracle 23ai is required for AI features. Current version: '.$result['version']);

                return self::FAILURE;
            }

            $this->line('  <fg=green>✓</> Oracle 23ai confirmed: '.$result['version']);
        } catch (Throwable $e) {
            $this->error('Connection failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $profileName = $this->option('profile');
        $credentialName = $this->option('credential');
        $tables = $this->option('tables');

        if (! $credentialName) {
            $credentialName = $this->ask('Enter the OCI credential name (created via DBMS_CLOUD.CREATE_CREDENTIAL)');
        }

        $this->info("Creating Select AI profile '{$profileName}'...");

        try {
            $selectAi->createProfile($profileName, $credentialName, $tables);
            $this->line("  <fg=green>✓</> Profile '{$profileName}' created successfully.");
            $this->line('');
            $this->line('  Test with: php artisan tinker');
            $this->line("  > app(\\App\\Services\\Oracle\\SelectAiService::class)->query('list all tables', '{$profileName}')");
        } catch (Throwable $e) {
            $this->error('Failed to create profile: '.$e->getMessage());
            $this->warn('Ensure the user has EXECUTE privilege on DBMS_CLOUD_AI.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
