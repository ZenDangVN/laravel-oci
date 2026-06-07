<?php

namespace App\Services\Oracle;

use Illuminate\Support\Facades\DB;

class VectorSearchService
{
    /**
     * Find the top-K most similar rows using Oracle 23ai VECTOR_DISTANCE.
     *
     * The $vectorColumn must be an Oracle VECTOR column.
     * The $queryVector must have the same dimensionality as the stored vectors.
     *
     * @param  array<int, float>  $queryVector
     * @return array<int, object>
     */
    public function similaritySearch(
        string $table,
        string $vectorColumn,
        array $queryVector,
        int $topK = 10,
        string $metric = 'COSINE'
    ): array {
        $literal = '['.implode(',', $queryVector).']';

        return DB::connection('oracle')->select(
            "SELECT id, content,
                    VECTOR_DISTANCE({$vectorColumn}, TO_VECTOR(:qv), {$metric}) AS score
             FROM {$table}
             ORDER BY score ASC
             FETCH FIRST :topk ROWS ONLY",
            [':qv' => $literal, ':topk' => $topK]
        );
    }

    /**
     * Insert a vector embedding into an Oracle VECTOR column using a raw statement.
     *
     * Use this when Eloquent cannot natively bind VECTOR literals.
     *
     * @param  array<int, float>  $embedding
     */
    public function insertEmbedding(string $table, int $id, string $vectorColumn, array $embedding): bool
    {
        $literal = '['.implode(',', $embedding).']';

        return DB::connection('oracle')->statement(
            "UPDATE {$table} SET {$vectorColumn} = TO_VECTOR(:emb) WHERE id = :id",
            [':emb' => $literal, ':id' => $id]
        );
    }
}
