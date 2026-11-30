<?php

use Illuminate\Support\Facades\DB;

it('responds on the framework health check', function () {
    $this->get('/up')->assertOk();
});

it('responds on the API health check', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('runs feature tests on MySQL, not SQLite', function () {
    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('bahsas_testing');
});

it('migrates the full schema', function () {
    $tables = collect(DB::select('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'))
        ->pluck('name');

    expect($tables)->toContain('users', 'stock_balances', 'stock_movements', 'invoices', 'invoice_sequences', 'audit_logs');
});
