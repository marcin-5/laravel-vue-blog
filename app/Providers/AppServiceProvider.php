<?php

namespace App\Providers;

use App\Models\Blog;
use App\Models\Category;
use App\Models\PageView;
use App\Models\Post;
use App\Models\User;
use App\Observers\BlogObserver;
use App\Observers\CategoryObserver;
use App\Observers\IndexNowObserver;
use App\Observers\PageViewObserver;
use App\Observers\PostObserver;
use App\Services\MarkdownService;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationFailed;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Worker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(MarkdownService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        // Dynamic session domain to support subdomains on multiple main domains
        if (!app()->runningInConsole()) {
            $host = request()->getHost();
            $mainDomains = [config('app.domain'), config('app.domain_secondary')];
            foreach ($mainDomains as $domain) {
                if ($domain && (str_ends_with($host, $domain) || $host === $domain)) {
                    config(['session.domain' => '.' . $domain]);
                    break;
                }
            }
        }

        // Model observers for cross-cutting slug generation logic
        Blog::observe(BlogObserver::class);
        Blog::observe(IndexNowObserver::class);
        Post::observe(PostObserver::class);
        Post::observe(IndexNowObserver::class);
        Category::observe(CategoryObserver::class);
        PageView::observe(PageViewObserver::class);

        // Implicitly grant "Admin" role all permissions
        Gate::before(static function (User $user) {
            return $user->isAdmin() ? true : null;
        });

        // Authorization gates to control dashboard access and blog management
        Gate::define('view_blogs', static function (User $user): bool {
            return $user->isBlogger() || $user->isAdmin();
        });

        Gate::define('view_admin_stats', static function (User $user): bool {
            return $user->isAdmin();
        });

        // Authorization gate to control who can create a blog (fallback when not using policies)
        Gate::define('create-blog', static function (User $user): bool {
            return $user->can('view_blogs');
        });

        // Only admins can edit the blog_quota attribute on users
        Gate::define('edit-user-blog-quota', static function (User $user): bool {
            return $user->isAdmin();
        });

        $this->registerDatabaseMonitoring();
        $this->registerQueueMonitoring();
        $this->registerScheduleMonitoring();
    }

    private function registerDatabaseMonitoring(): void
    {
        DB::whenTransactionRunsLongerThan(
            config('database.monitoring.slow_transaction_ms'),
            static function (
                Connection $connection,
                TransactionCommitted|TransactionRolledBack $event,
                float $duration,
            ): void {
                Log::warning('Slow database transaction', [
                    'connection' => $connection->getName(),
                    'duration_ms' => $duration,
                    'result' => $event instanceof TransactionCommitted ? 'commit' : 'rollback',
                ]);
            },
        );

        Event::listen(static function (MigrationEnded $event): void {
            if ($event->duration === null || $event->duration <= config('database.monitoring.slow_migration_ms')) {
                return;
            }

            Log::warning('Slow migration', [
                'migration' => $event->name,
                'method' => $event->method,
                'duration_ms' => $event->duration,
            ]);
        });

        Event::listen(static function (MigrationFailed $event): void {
            Log::critical('Migration failed', [
                'migration' => $event->name,
                'method' => $event->method,
                'exception' => $event->exception,
            ]);
        });
    }

    private function registerQueueMonitoring(): void
    {
        Event::listen(static function (JobAttempted $event): void {
            Log::debug('Queue job attempt completed', [
                'connection' => $event->connectionName,
                'job' => $event->job->resolveName(),
                'duration_ms' => $event->duration,
                'memory_usage_mb' => $event->memoryUsage,
            ]);
        });

        Queue::whenJobRunsLongerThan(
            config('queue.monitoring.slow_job_ms'),
            static function (Job $job, float $duration): void {
                Log::warning('Slow queue job', [
                    'job' => $job->resolveName(),
                    'duration_ms' => $duration,
                ]);
            },
        );

        Worker::reportUsing(static function (Throwable $exception, Job $job): void {
            if ($job->hasFailed()) {
                report($exception);

                return;
            }

            Log::warning('Queue job attempt failed', [
                'job' => $job->resolveName(),
                'attempt' => $job->attempts(),
                'exception' => $exception,
            ]);
        });
    }

    private function registerScheduleMonitoring(): void
    {
        Schedule::whenTaskRunsLongerThan(
            config('queue.monitoring.slow_scheduled_task_seconds'),
            static function (ScheduledEvent $task, float $runtime): void {
                Log::warning('Slow scheduled task', [
                    'task' => $task->getSummaryForDisplay(),
                    'runtime_s' => $runtime,
                ]);
            },
        );

        Event::listen(static function (ScheduledTaskSkipped $event): void {
            Log::info('Scheduled task skipped', [
                'task' => $event->task->getSummaryForDisplay(),
                'reason' => $event->reason?->value,
            ]);
        });
    }
}
