<?php

use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Worker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Psr\Log\NullLogger;

use function Pest\Laravel\mock;

$originalSlowTransactionMsProcess = getenv('DB_SLOW_TRANSACTION_MS');
$originalSlowTransactionMsEnvironment = $_ENV['DB_SLOW_TRANSACTION_MS'] ?? null;
$hasOriginalSlowTransactionMsEnvironment = array_key_exists('DB_SLOW_TRANSACTION_MS', $_ENV);
$originalSlowTransactionMsServer = $_SERVER['DB_SLOW_TRANSACTION_MS'] ?? null;
$hasOriginalSlowTransactionMsServer = array_key_exists('DB_SLOW_TRANSACTION_MS', $_SERVER);

beforeAll(function (): void {
    putenv('DB_SLOW_TRANSACTION_MS=0');
    $_ENV['DB_SLOW_TRANSACTION_MS'] = '0';
    $_SERVER['DB_SLOW_TRANSACTION_MS'] = '0';
});

afterAll(function () use (
    $originalSlowTransactionMsProcess,
    $originalSlowTransactionMsEnvironment,
    $hasOriginalSlowTransactionMsEnvironment,
    $originalSlowTransactionMsServer,
    $hasOriginalSlowTransactionMsServer,
): void {
    if ($originalSlowTransactionMsProcess === false) {
        putenv('DB_SLOW_TRANSACTION_MS');
    } else {
        putenv("DB_SLOW_TRANSACTION_MS={$originalSlowTransactionMsProcess}");
    }

    if ($hasOriginalSlowTransactionMsEnvironment) {
        $_ENV['DB_SLOW_TRANSACTION_MS'] = $originalSlowTransactionMsEnvironment;
    } else {
        unset($_ENV['DB_SLOW_TRANSACTION_MS']);
    }

    if ($hasOriginalSlowTransactionMsServer) {
        $_SERVER['DB_SLOW_TRANSACTION_MS'] = $originalSlowTransactionMsServer;
    } else {
        unset($_SERVER['DB_SLOW_TRANSACTION_MS']);
    }
});

afterEach(function (): void {
    Worker::reportUsing(null);
    Log::swap(new NullLogger);
});

it('logs slow transaction duration and commit result', function () {
    DB::commit();
    Log::spy();

    DB::transaction(function (): void {
        DB::select('select 1');
    });

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
        return $message === 'Slow database transaction'
            && $context['connection'] === DB::connection()->getName()
            && $context['duration_ms'] > 0
            && $context['result'] === 'commit';
    });
});

it('logs slow transaction duration and rollback result', function () {
    DB::commit();
    Log::spy();

    DB::beginTransaction();
    DB::select('select 1');
    DB::rollBack();

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
        return $message === 'Slow database transaction'
            && $context['connection'] === DB::connection()->getName()
            && $context['duration_ms'] > 0
            && $context['result'] === 'rollback';
    });
});

it('logs migrations that exceed the configured duration threshold', function () {
    Log::spy();
    $threshold = config('database.monitoring.slow_migration_ms');

    $migration = new class extends Migration {
        public function up(): void {}

        public function down(): void {}
    };

    Event::dispatch(new MigrationEnded($migration, 'up', 'test_migration', $threshold + 1));

    Log::shouldHaveReceived('warning')->once()->with('Slow migration', [
        'migration' => 'test_migration',
        'method' => 'up',
        'duration_ms' => $threshold + 1,
    ]);
});

it('logs each queue attempt with its duration and peak memory', function () {
    Log::spy();
    $job = mock(Job::class);
    $job->shouldReceive('resolveName')->once()->andReturn('App\\Jobs\\ExampleJob');

    Event::dispatch(new JobAttempted('redis', $job, null, 125.5, 48.25));

    Log::shouldHaveReceived('debug')->once()->with('Queue job attempt completed', [
        'connection' => 'redis',
        'job' => 'App\\Jobs\\ExampleJob',
        'duration_ms' => 125.5,
        'memory_usage_mb' => 48.25,
    ]);
});

it('reports a job exception only after the final retry fails', function () {
    Exceptions::fake();
    Log::spy();

    $reportCallback = (new ReflectionClass(Worker::class))->getStaticProperties()['reportCallback'];
    expect($reportCallback)->toBeCallable();

    $job = mock(Job::class);
    $job->shouldReceive('hasFailed')->andReturn(false, false, true);
    $job->shouldReceive('resolveName')->twice()->andReturn('App\\Jobs\\RetryableJob');
    $job->shouldReceive('attempts')->twice()->andReturn(1, 2);
    $exception = new RuntimeException('The job failed.');

    $reportCallback($exception, $job);
    $reportCallback($exception, $job);
    $reportCallback($exception, $job);

    Log::shouldHaveReceived('warning')->twice()->withArgs(function (string $message, array $context) use ($exception): bool {
        return $message === 'Queue job attempt failed'
            && $context['job'] === 'App\\Jobs\\RetryableJob'
            && in_array($context['attempt'], [1, 2], true)
            && $context['exception'] === $exception;
    });
    Exceptions::assertReported(fn(RuntimeException $reportedException): bool => $reportedException === $exception);
    Exceptions::assertReportedCount(1);
});
