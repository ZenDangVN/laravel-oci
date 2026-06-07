<?php

namespace App\Services\Oracle;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class OracleConnectionService
{
    /**
     * Verify the Oracle connection and return metadata.
     *
     * @return array{connected: bool, version: string, is_23ai: bool}
     */
    public function verify(): array
    {
        DB::connection('oracle')->getPdo();

        $row = DB::connection('oracle')->selectOne('SELECT BANNER_FULL FROM V$VERSION');

        $version = $row?->banner_full ?? $row?->BANNER_FULL ?? 'unknown';

        return [
            'connected' => true,
            'version' => $version,
            'is_23ai' => str_contains($version, '23'),
        ];
    }

    /**
     * Check whether Oracle VECTOR type (23ai) is available in ALL_TYPES.
     */
    public function supportsVectorType(): bool
    {
        $row = DB::connection('oracle')->selectOne(
            "SELECT COUNT(*) AS cnt FROM ALL_TYPES WHERE TYPE_NAME = 'VECTOR'"
        );

        return ($row?->cnt ?? $row?->CNT ?? 0) > 0;
    }

    /**
     * Run a SELECT 1 FROM DUAL smoke-test.
     *
     * @throws RuntimeException if the query fails
     */
    public function ping(): bool
    {
        $row = DB::connection('oracle')->selectOne('SELECT 1 AS alive FROM DUAL');

        return ($row?->alive ?? $row?->ALIVE ?? 0) === 1;
    }
}
