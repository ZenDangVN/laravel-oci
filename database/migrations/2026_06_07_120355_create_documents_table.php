<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skip on non-Oracle environments (e.g. SQLite in tests).
        if (! extension_loaded('oci8') || config('database.default') !== 'oracle') {
            return;
        }

        // Drop if exists to recover from any previous partial migration run.
        Schema::connection('oracle')->dropIfExists('documents');

        Schema::connection('oracle')->create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('content');  // Maps to CLOB in Oracle
            $table->string('source_url', 2000)->nullable();
            $table->timestamps();
        });

        // VECTOR type and VECTOR INDEX are Oracle 23ai features only.
        // Skip gracefully on Oracle 19c/21c where the type does not exist.
        if ($this->supportsVectorType()) {
            DB::connection('oracle')->statement(
                'ALTER TABLE documents ADD (embedding VECTOR(1536, FLOAT32))'
            );

            DB::connection('oracle')->statement(
                'CREATE VECTOR INDEX documents_embedding_idx ON documents(embedding)
                 ORGANIZATION INMEMORY NEIGHBOR GRAPH
                 DISTANCE COSINE
                 WITH TARGET ACCURACY 95'
            );
        }
    }

    public function down(): void
    {
        if (! extension_loaded('oci8') || config('database.default') !== 'oracle') {
            return;
        }

        Schema::connection('oracle')->dropIfExists('documents');
    }

    /**
     * Check if the connected Oracle instance supports the VECTOR type (Oracle 23ai+).
     * Queries ALL_TYPES to avoid attempting a syntax-level check on older versions.
     */
    private function supportsVectorType(): bool
    {
        $row = DB::connection('oracle')->selectOne(
            "SELECT COUNT(*) AS cnt FROM ALL_TYPES WHERE TYPE_NAME = 'VECTOR'"
        );

        return ($row?->cnt ?? $row?->CNT ?? 0) > 0;
    }
};
