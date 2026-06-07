<?php

namespace App\Services\Oracle;

use Illuminate\Support\Facades\DB;

class SelectAiService
{
    /**
     * Execute a natural-language query using Oracle Select AI.
     *
     * Prerequisites:
     *  - A Select AI profile must exist in the DB (created via oracle:setup-ai).
     *  - The connected user must have EXECUTE on DBMS_CLOUD_AI.
     *
     * @return array<int, object>
     */
    public function query(string $naturalLanguageQuestion, string $profile = 'default'): array
    {
        DB::connection('oracle')->statement(
            'BEGIN DBMS_CLOUD_AI.SET_PROFILE(profile_name => :profile); END;',
            [':profile' => $profile]
        );

        return DB::connection('oracle')->select("SELECT AI {$naturalLanguageQuestion}");
    }

    /**
     * Generate SQL for a natural-language question without executing it.
     *
     * @return string The generated SQL statement
     */
    public function generateSql(string $naturalLanguageQuestion, string $profile = 'default'): string
    {
        DB::connection('oracle')->statement(
            'BEGIN DBMS_CLOUD_AI.SET_PROFILE(profile_name => :profile); END;',
            [':profile' => $profile]
        );

        $row = DB::connection('oracle')->selectOne(
            "SELECT AI SHOWSQL {$naturalLanguageQuestion}"
        );

        return $row?->sql_text ?? $row?->SQL_TEXT ?? '';
    }

    /**
     * Create a Select AI profile backed by an OCI Generative AI credential.
     *
     * This is a one-time setup operation. The credential must already exist
     * (created via DBMS_CLOUD.CREATE_CREDENTIAL referencing an OCI API key).
     *
     * @param  array<string, string>  $tables  Table names to expose to Select AI
     */
    public function createProfile(string $profileName, string $credentialName, array $tables = []): void
    {
        $tableList = empty($tables) ? '' : ', "object_list": ['.implode(
            ', ',
            array_map(fn ($t) => '{"name": "'.$t.'"}', $tables)
        ).']';

        DB::connection('oracle')->statement(
            "BEGIN
                DBMS_CLOUD_AI.CREATE_PROFILE(
                    profile_name => :name,
                    attributes   => '{\"provider\": \"oci\", \"credential_name\": \"{$credentialName}\"{$tableList}}'
                );
             END;",
            [':name' => $profileName]
        );
    }
}
