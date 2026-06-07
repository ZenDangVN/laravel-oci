<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Adds Oracle 23ai VECTOR_DISTANCE-based similarity search to an Eloquent model.
 *
 * The model must have a VECTOR column in Oracle. Implementing classes must
 * define getVectorColumn() to return that column's name.
 */
trait HasVectorEmbedding
{
    /**
     * Return the name of the VECTOR column on this model's table.
     */
    abstract public function getVectorColumn(): string;

    /**
     * Scope: order results by cosine similarity to $embedding and limit to $topK rows.
     *
     * @param  array<int, float>  $embedding
     */
    public function scopeVectorSearch(Builder $query, array $embedding, int $topK = 10, string $metric = 'COSINE'): Builder
    {
        $literal = '['.implode(',', $embedding).']';

        return $query
            ->selectRaw('*, VECTOR_DISTANCE('.$this->getVectorColumn().', TO_VECTOR(?), '.$metric.') AS vector_score', [$literal])
            ->orderBy('vector_score')
            ->limit($topK);
    }
}
