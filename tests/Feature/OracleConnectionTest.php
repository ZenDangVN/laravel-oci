<?php

use App\Services\Oracle\OracleConnectionService;
use Illuminate\Support\Facades\DB;

/**
 * Oracle integration tests — require a real ADB connection.
 *
 * Run with: ORACLE_INTEGRATION_TESTS=true php artisan test --compact --group=oracle
 */
test('oracle oci8 extension is loaded', function () {
    expect(extension_loaded('oci8'))->toBeTrue();
})->group('oracle');

test('oracle connection is established', function () {
    if (! env('ORACLE_INTEGRATION_TESTS')) {
        $this->markTestSkipped('Set ORACLE_INTEGRATION_TESTS=true to run Oracle integration tests.');
    }

    $pdo = DB::connection('oracle')->getPdo();

    expect($pdo)->not->toBeNull();
})->group('oracle');

test('oracle version is 23ai', function () {
    if (! env('ORACLE_INTEGRATION_TESTS')) {
        $this->markTestSkipped('Set ORACLE_INTEGRATION_TESTS=true to run Oracle integration tests.');
    }

    $service = app(OracleConnectionService::class);
    $result = $service->verify();

    expect($result['connected'])->toBeTrue()
        ->and($result['is_23ai'])->toBeTrue();
})->group('oracle');

test('oracle vector type is supported', function () {
    if (! env('ORACLE_INTEGRATION_TESTS')) {
        $this->markTestSkipped('Set ORACLE_INTEGRATION_TESTS=true to run Oracle integration tests.');
    }

    $service = app(OracleConnectionService::class);

    expect($service->supportsVectorType())->toBeTrue();
})->group('oracle');

test('oracle ping succeeds', function () {
    if (! env('ORACLE_INTEGRATION_TESTS')) {
        $this->markTestSkipped('Set ORACLE_INTEGRATION_TESTS=true to run Oracle integration tests.');
    }

    $service = app(OracleConnectionService::class);

    expect($service->ping())->toBeTrue();
})->group('oracle');
