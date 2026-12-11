<?php

use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Scheduling\ScheduledTaskSkipReason;
use Illuminate\Database\Events\MigrationFailed;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Worker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Psr\Log\NullLogger;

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

it('logs failed migrations at critical level', function () {
    Log::spy();

    $migration = new class extends Migration {
        public function up(): void {}

        public function down(): void {}
    };
    $exception = new RuntimeException('The migration failed.');

    Event::dispatch(new MigrationFailed($migration, 'up', 'test_migration', $exception));

    Log::shouldHaveReceived('critical')->once()->with('Migration failed', [
        'migration' => 'test_migration',
        'method' => 'up',
        'exception' => $exception,
    ]);
});

it('logs scheduled tasks that exceed the configured duration threshold', function () {
    Log::spy();
    $task = Schedule::command('newsletter:send')->everyMinute();
    $runtime = (float) config('queue.monitoring.slow_scheduled_task_seconds') + 1;

    Event::dispatch(new ScheduledTaskFinished($task, $runtime));

    Log::shouldHaveReceived('warning')->once()->with('Slow scheduled task', [
        'task' => $task->getSummaryForDisplay(),
        'runtime_s' => $runtime,
    ]);
});

it('logs why a scheduled task was skipped', function () {
    Log::spy();
    $task = Schedule::command('newsletter:send')->everyMinute();

    Event::dispatch(new ScheduledTaskSkipped($task, ScheduledTaskSkipReason::Paused));

    Log::shouldHaveReceived('info')->once()->with('Scheduled task skipped', [
        'task' => $task->getSummaryForDisplay(),
        'reason' => ScheduledTaskSkipReason::Paused->value,
    ]);
});

it('logs each queue attempt with its duration and peak memory', function () {
    Log::spy();
    $job = $this->mock(Job::class);
    $job->shouldReceive('resolveName')->once()->andReturn('App\\Jobs\\ExampleJob');

    Event::dispatch(new JobAttempted('redis', $job, null, 125.5, 48.25));

    Log::shouldHaveReceived('debug')->once()->with('Queue job attempt completed', [
        'connection' => 'redis',
        'job' => 'App\\Jobs\\ExampleJob',
        'duration_ms' => 125.5,
        'memory_usage_mb' => 48.25,
    ]);
});

it('logs queue jobs that exceed the configured duration threshold', function () {
    Log::spy();
    $job = $this->mock(Job::class);
    $job->shouldReceive('resolveName')->twice()->andReturn('App\\Jobs\\SlowJob');
    $duration = (float) config('queue.monitoring.slow_job_ms') + 1;

    Event::dispatch(new JobAttempted('redis', $job, null, $duration, 48.25));

    Log::shouldHaveReceived('warning')->once()->with('Slow queue job', [
        'job' => 'App\\Jobs\\SlowJob',
        'duration_ms' => $duration,
    ]);
});

it('reports a job exception only after the final retry fails', function () {
    Exceptions::fake();
    Log::spy();

    $reportCallback = (new ReflectionClass(Worker::class))->getStaticProperties()['reportCallback'];
    expect($reportCallback)->toBeCallable();

    $job = $this->mock(Job::class);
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
