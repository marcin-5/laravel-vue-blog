<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('does not initialize the statistics coverage date without explicit configuration', function () {
    config(['stats.complete_from' => null]);

    $this->artisan('stats:initialize-metadata')->assertExitCode(1);

    expect(DB::table('statistics_metadata')->count())->toBe(0);
});

it('initializes the statistics coverage date once from explicit configuration', function () {
    config(['stats.complete_from' => '2026-12-13 00:00:00']);

    $this->artisan('stats:initialize-metadata')->assertExitCode(0);

    expect(DB::table('statistics_metadata')->where('id', 1)->value('complete_from'))
        ->toBe('2026-12-13 00:00:00');

    config(['stats.complete_from' => '2027-01-01 00:00:00']);
    $this->artisan('stats:initialize-metadata')->assertExitCode(0);

    expect(DB::table('statistics_metadata')->where('id', 1)->value('complete_from'))
        ->toBe('2026-12-13 00:00:00');
});

it('rejects statistics metadata rows whose id is not the singleton value', function () {
    expect(static fn() => DB::table('statistics_metadata')->insert([
        'id' => 2,
        'complete_from' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
