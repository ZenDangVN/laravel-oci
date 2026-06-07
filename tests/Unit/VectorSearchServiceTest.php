<?php

use App\Services\Oracle\VectorSearchService;
use Illuminate\Support\Facades\DB;

test('vector search service builds correct query and returns results', function () {
    DB::shouldReceive('connection')
        ->with('oracle')
        ->andReturnSelf();

    DB::shouldReceive('select')
        ->once()
        ->with(
            Mockery::pattern('/VECTOR_DISTANCE/'),
            Mockery::type('array')
        )
        ->andReturn([]);

    $service = new VectorSearchService;
    $result = $service->similaritySearch('documents', 'embedding', [0.1, 0.2, 0.3], 5);

    expect($result)->toBeArray();
});

test('insert embedding service calls update statement', function () {
    DB::shouldReceive('connection')
        ->with('oracle')
        ->andReturnSelf();

    DB::shouldReceive('statement')
        ->once()
        ->with(
            Mockery::pattern('/TO_VECTOR/'),
            Mockery::type('array')
        )
        ->andReturn(true);

    $service = new VectorSearchService;
    $result = $service->insertEmbedding('documents', 1, 'embedding', [0.1, 0.2, 0.3]);

    expect($result)->toBeTrue();
});
