<?php

use App\Enums\UserRole;
use App\Jobs\IndexNowSubmitJob;
use App\Jobs\SendNewsletterNotification;
use App\Jobs\SendPrivateMessageNotification;
use App\Models\Blog;
use App\Models\IndexNowSubmission;
use App\Models\NewsletterLog;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('only admins can open the logs page', function () {
    $user = User::factory()->create(['role' => UserRole::Blogger->value]);

    $this
        ->actingAs($user)
        ->get(route('admin.logs.index'))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->get(route('admin.logs.index', ['type' => 'app-errors']))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->get(route('admin.logs.index', ['type' => 'failed-jobs']))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->get(route('admin.logs.index', ['type' => 'mail']))
        ->assertForbidden();
});

test('guests cannot view general failed jobs', function () {
    $this
        ->get(route('admin.logs.index', ['type' => 'failed-jobs']))
        ->assertRedirect(route('login'));

    $this
        ->get(route('admin.logs.index', ['type' => 'mail']))
        ->assertRedirect(route('login'));
});

test('admin can view newsletter history without subscriber details', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $blog = createBlog(['name' => 'Newsletter blog'], $admin);
    $post = createPost($blog, ['title' => 'Newsletter post']);
    $subscription = createSubscription($blog, ['email' => 'private-subscriber@example.test']);

    NewsletterLog::create([
        'newsletter_subscription_id' => $subscription->id,
        'post_id' => $post->id,
        'sent_at' => '2026-12-11 13:20:00',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'mail']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('type', 'mail')
            ->where('newsletter.available', true)
            ->where('newsletter.logs.total', 1)
            ->where('newsletter.logs.data.0.sent_at', '2026-12-11 13:20:00')
            ->where('newsletter.logs.data.0.blogName', 'Newsletter blog')
            ->where('newsletter.logs.data.0.postTitle', 'Newsletter post')
            ->missing('newsletter.logs.data.0.newsletter_subscription_id')
            ->where('failedMailJobs.available', true),
        )
        ->assertDontSee('private-subscriber@example.test');
});

test('admin sees only exact allowlisted mail job classes with redacted exception details', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $newsletterJobUuid = insertAdminFailedJob(
        'mail',
        [
            'displayName' => SendNewsletterNotification::class,
            'email' => 'payload-private@example.test',
            'body' => 'private-message-body',
        ],
        "Symfony\\Component\\Mailer\\Exception\\TransportException: Delivery to private@example.test password=private-password, token=private-token\n#0 /private/mail-stack-secret.php(10)",
        '2026-12-11 13:20:00',
    );
    insertAdminFailedJob(
        'mail',
        [
            'displayName' => SendPrivateMessageNotification::class,
        ],
        'RuntimeException: private message notification failed',
        '2026-12-11 13:15:00',
    );
    insertAdminFailedJob(
        'mail',
        [
            'displayName' => 'App\\Jobs\\OtherJob',
            'data' => ['message' => SendNewsletterNotification::class],
        ],
        'RuntimeException: unrelated job failed',
        '2026-12-11 13:10:00',
    );

    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'redis',
        'queue' => 'mail',
        'payload' => 'not-json',
        'exception' => 'Invalid payload exception',
        'failed_at' => '2026-12-11 13:25:00',
    ]);

    $response = $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', [
            'type' => 'mail',
            'jobType' => SendNewsletterNotification::class,
        ]));

    $response
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('failedMailJobs.available', true)
            ->where('filters.jobType', SendNewsletterNotification::class)
            ->where('failedMailJobs.logs.total', 1)
            ->where('failedMailJobs.logs.data.0.uuid', $newsletterJobUuid)
            ->where('failedMailJobs.logs.data.0.jobType', SendNewsletterNotification::class)
            ->where('failedMailJobs.logs.data.0.exceptionClass', 'Symfony\\Component\\Mailer\\Exception\\TransportException')
            ->where(
                'failedMailJobs.logs.data.0.exceptionPreview',
                'Symfony\\Component\\Mailer\\Exception\\TransportException: Delivery to p***@example.test password=[REDACTED], token=[REDACTED]',
            )
            ->missing('failedMailJobs.logs.data.0.payload')
            ->missing('failedMailJobs.logs.data.0.exception'),
        );

    $response
        ->assertDontSee('payload-private@example.test')
        ->assertDontSee('private-message-body')
        ->assertDontSee('private-password')
        ->assertDontSee('private-token')
        ->assertDontSee('mail-stack-secret');

    $longFailureUuid = insertAdminFailedJob(
        'mail',
        ['displayName' => SendPrivateMessageNotification::class],
        'RuntimeException: ' . str_repeat('x', 600) . "\n#0 /private/long-mail-stack.php(10)",
        '2026-12-11 13:30:00',
    );

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'mail']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('failedMailJobs.logs.total', 3)
            ->where('failedMailJobs.logs.data.0.uuid', $longFailureUuid)
            ->where(
                'failedMailJobs.logs.data.0.exceptionPreview',
                fn(string $preview): bool => mb_strlen($preview) === 500 && mb_substr($preview, -1) === '…',
            ),
        );
});

test('mail log sources use independent paginators and include old records without a date filter', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $blog = createBlog([], $admin);
    $this->travelTo('2026-12-11 13:30:00');

    foreach (range(0, 10) as $number) {
        $post = createPost($blog, ['title' => "Newsletter issue {$number}"]);
        $subscription = createSubscription($blog);
        $timestamp = $number === 0
            ? '2026-01-01 10:00:00'
            : now()->subMinutes($number)->toDateTimeString();

        NewsletterLog::create([
            'newsletter_subscription_id' => $subscription->id,
            'post_id' => $post->id,
            'sent_at' => $timestamp,
        ]);

        insertAdminFailedJob(
            'mail',
            ['displayName' => SendNewsletterNotification::class],
            "RuntimeException: failed {$number}",
            $timestamp,
        );
    }

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', [
            'type' => 'mail',
            'per_page' => 10,
            'newsletter_page' => 2,
            'failed_mail_page' => 1,
        ]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('newsletter.logs.total', 11)
            ->where('newsletter.logs.current_page', 2)
            ->where('newsletter.logs.data.0.postTitle', 'Newsletter issue 0')
            ->where('failedMailJobs.logs.total', 11)
            ->where('failedMailJobs.logs.current_page', 1)
            ->where('failedMailJobs.logs.data', fn(Collection $data): bool => $data->count() === 10),
        );

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', [
            'type' => 'mail',
            'from' => '2026-12-11',
            'to' => '2026-12-11',
        ]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('newsletter.logs.total', 10)
            ->where('failedMailJobs.logs.total', 10),
        );
});

test('mail log filters reject unknown job classes and reversed date ranges', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'mail', 'jobType' => 'App\\Jobs\\UnknownJob']))
        ->assertSessionHasErrors('jobType');

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', [
            'type' => 'mail',
            'from' => '2026-12-12',
            'to' => '2026-12-11',
        ]))
        ->assertSessionHasErrors('to');
});

test('mail log sources are unavailable when their tables are missing', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    Schema::drop('newsletter_logs');
    Schema::drop('failed_jobs');

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'mail']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('newsletter.available', false)
            ->where('newsletter.logs.total', 0)
            ->where('failedMailJobs.available', false)
            ->where('failedMailJobs.logs.total', 0),
        );
});

test('failed mail jobs are unavailable when failed-job storage is disabled', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    config(['queue.failed.driver' => 'null']);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'mail']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('newsletter.available', true)
            ->where('failedMailJobs.available', false),
        );
});

test('admin sees newest submissions with related blog and post details', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $blog = Blog::factory()->create(['user_id' => $admin->id, 'name' => 'History blog']);
    $post = Post::factory()->create([
        'user_id' => $admin->id,
        'blog_id' => $blog->id,
        'title' => 'History post',
    ]);

    IndexNowSubmission::create([
        'url' => 'https://example.test/older',
        'blog_id' => $blog->id,
        'post_id' => $post->id,
        'succeeded' => false,
        'http_status' => 500,
        'submitted_at' => now()->subMinute(),
    ]);
    IndexNowSubmission::create([
        'url' => 'https://example.test/newer',
        'blog_id' => $blog->id,
        'post_id' => $post->id,
        'succeeded' => true,
        'http_status' => 200,
        'submitted_at' => now(),
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/admin/Logs')
            ->where('type', 'indexnow')
            ->where('perPage', 25)
            ->where('logs.data.0.url', 'https://example.test/newer')
            ->where('logs.data.0.blog.name', 'History blog')
            ->where('logs.data.0.post.title', 'History post')
            ->where('logs.data.1.url', 'https://example.test/older')
            ->where('logs.data.1.succeeded', false)
            ->where('logTypes.0.value', 'indexnow'),
        );
});

test('admin can view normalized application errors without changing IndexNow props', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->travelTo('2026-12-11 13:30:00');

    withAdminLogsFeatureDirectory(function (string $directory) use ($admin): void {
        $path = $directory . '/laravel.log';
        writeAdminLogsFeatureFile($path, implode("\n", [
            '[2026-12-11 13:15:00] local.ERROR: Request failed password="hidden-password"',
            '{"method":"POST","url":"https://example.test/admin/logs?token=hidden-query","request_id":"correlation-123","password":"hidden-context"}',
            '[2026-12-11 13:20:00] local.CRITICAL: Service unavailable',
            '[2026-12-11 13:30:00] local.WARNING: Not an application error',
            '',
        ]));
        configureAdminLogsFeatureSource('single', 'single', $path);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.logs.index', ['type' => 'app-errors']));

        $response
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/admin/Logs')
                ->where('type', 'app-errors')
                ->where('logTypes.0.value', 'indexnow')
                ->where('logTypes.1.value', 'app-errors')
                ->where('appErrors.source.available', true)
                ->where('appErrors.source.channel', 'single')
                ->where('appErrors.filters.level', 'all')
                ->where('appErrors.logs.total', 2)
                ->where('appErrors.logs.data.0.level', 'critical')
                ->where('appErrors.logs.data.0.message', 'Service unavailable')
                ->where('appErrors.logs.data.1.level', 'error')
                ->where('appErrors.logs.data.1.method', 'POST')
                ->where('appErrors.logs.data.1.path', '/admin/logs')
                ->where('appErrors.logs.data.1.correlation_id', 'correlation-123')
                ->where(
                    'appErrors.logs.data.1.message',
                    fn(string $message): bool => str_contains($message, '[REDACTED]')
                        && !str_contains($message, 'hidden-password')
                        && !str_contains($message, 'hidden-context')
                        && !str_contains($message, 'hidden-query'),
                ),
            );
    });
});

test('application error filters default to one full day in the application timezone', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $timezone = 'America/Los_Angeles';
    config(['app.timezone' => $timezone]);
    $this->travelTo(CarbonImmutable::parse('2026-03-08 02:00:00', 'UTC'));

    withAdminLogsFeatureDirectory(function (string $directory) use ($admin): void {
        $path = $directory . '/laravel.log';
        writeAdminLogsFeatureFile($path, implode("\n", [
            '[2026-03-07 23:59:59] local.ERROR: Previous local day',
            '[2026-03-08 00:00:00] local.CRITICAL: Current local day',
        ]));
        configureAdminLogsFeatureSource('single', 'single', $path);

        $this
            ->actingAs($admin)
            ->get(route('admin.logs.index', ['type' => 'app-errors']))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('appErrors.filters.date_mode', 'preset')
                ->where('appErrors.filters.days', 1)
                ->where('appErrors.filters.from', '2026-03-07')
                ->where('appErrors.filters.to', '2026-03-07')
                ->where('appErrors.logs.total', 1)
                ->where('appErrors.logs.data.0.message', 'Previous local day'),
            );
    });
});

test('application error presets include the requested number of full calendar days', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $timezone = 'America/Los_Angeles';
    config(['app.timezone' => $timezone]);
    $this->travelTo(CarbonImmutable::parse('2026-03-08 12:00:00', $timezone));

    withAdminLogsFeatureDirectory(function (string $directory) use ($admin): void {
        $path = $directory . '/laravel.log';
        writeAdminLogsFeatureFile($path, implode("\n", [
            '[2026-03-05 23:59:59] local.ERROR: Before preset range',
            '[2026-03-06 00:00:00] local.ERROR: First preset day',
            '[2026-03-07 12:00:00] local.ERROR: Second preset day',
            '[2026-03-08 23:59:59] local.ERROR: Last preset day',
        ]));
        configureAdminLogsFeatureSource('single', 'single', $path);

        $this
            ->actingAs($admin)
            ->get(route('admin.logs.index', ['type' => 'app-errors', 'date_mode' => 'preset', 'days' => 3]))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('appErrors.filters.date_mode', 'preset')
                ->where('appErrors.filters.days', 3)
                ->where('appErrors.filters.from', '2026-03-06')
                ->where('appErrors.filters.to', '2026-03-08')
                ->where('appErrors.logs.total', 3)
                ->where('appErrors.logs.data.0.message', 'Last preset day')
                ->where('appErrors.logs.data.2.message', 'First preset day'),
            );
    });
});

test('application error preset rejects a range longer than seven days', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);

    $this
        ->actingAs($admin)
        ->getJson(route('admin.logs.index', ['type' => 'app-errors', 'date_mode' => 'preset', 'days' => 8]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('days');
});

test('date filters include the whole day in the application timezone', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $timezone = 'America/Los_Angeles';
    config(['app.timezone' => $timezone]);
    $this->travelTo(CarbonImmutable::parse('2026-03-08 12:00:00', $timezone));

    withAdminLogsFeatureDirectory(function (string $directory) use ($admin): void {
        $path = $directory . '/laravel.log';
        writeAdminLogsFeatureFile($path, implode("\n", [
            '[2026-03-07 23:59:59] local.CRITICAL: Before the day',
            '[2026-03-08 00:00:00] local.ERROR: Start boundary',
            '[2026-03-08 23:59:59] local.CRITICAL: End boundary',
            '[2026-03-09 00:00:00] local.ERROR: After the day',
        ]));
        configureAdminLogsFeatureSource('single', 'single', $path);

        $this
            ->actingAs($admin)
            ->get(
                route('admin.logs.index', [
                    'type' => 'app-errors',
                    'from' => '2026-03-08',
                    'to' => '2026-03-08',
                ]),
            )
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('appErrors.logs.total', 2)
                ->where('appErrors.logs.data.0.message', 'End boundary')
                ->where('appErrors.logs.data.1.message', 'Start boundary')
                ->where('appErrors.filters.from', '2026-03-08')
                ->where('appErrors.filters.to', '2026-03-08')
                ->where('appErrors.filters.date_mode', 'custom'),
            );
    });
});

test('severity filters can select either error level', function (string $level, string $expectedLevel) {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->travelTo('2026-12-11 13:30:00');

    withAdminLogsFeatureDirectory(function (string $directory) use ($admin, $level, $expectedLevel): void {
        $path = $directory . '/laravel.log';
        writeAdminLogsFeatureFile($path, implode("\n", [
            '[2026-12-11 13:15:00] local.ERROR: Error entry',
            '[2026-12-11 13:20:00] local.CRITICAL: Critical entry',
        ]));
        configureAdminLogsFeatureSource('single', 'single', $path);

        $this
            ->actingAs($admin)
            ->get(route('admin.logs.index', ['type' => 'app-errors', 'level' => $level]))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('appErrors.filters.level', $level)
                ->where('appErrors.logs.total', 1)
                ->where('appErrors.logs.data.0.level', $expectedLevel),
            );
    });
})->with([
    'errors only' => ['error', 'error'],
    'critical only' => ['critical', 'critical'],
]);

test('application error pagination preserves filters and query parameters', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);

    withAdminLogsFeatureDirectory(function (string $directory) use ($admin): void {
        $path = $directory . '/laravel.log';
        $records = [];

        foreach (range(0, 11) as $number) {
            $timestamp = CarbonImmutable::parse('2026-12-11 12:00:00')->addSeconds($number)->format('Y-m-d H:i:s');
            $records[] = sprintf('[%s] local.ERROR: entry-%d', $timestamp, $number);
        }
        writeAdminLogsFeatureFile($path, implode("\n", $records));
        configureAdminLogsFeatureSource('single', 'single', $path);

        $this
            ->actingAs($admin)
            ->get(
                route('admin.logs.index', [
                    'type' => 'app-errors',
                    'per_page' => 10,
                    'page' => 2,
                    'level' => 'error',
                    'from' => '2026-12-11',
                    'to' => '2026-12-11',
                ]),
            )
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('appErrors.logs.current_page', 2)
                ->where('appErrors.logs.total', 12)
                ->where('appErrors.logs.data', fn(Collection $data): bool => $data->count() === 2)
                ->where('appErrors.logs.prev_page_url', fn(string $url): bool => str_contains($url, 'type=app-errors')
                    && str_contains($url, 'per_page=10')
                    && str_contains($url, 'level=error')
                    && str_contains($url, 'from=2026-12-11')
                    && str_contains($url, 'to=2026-12-11')),
            );
    });
});

test('application error filters reject invalid dates and levels', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'app-errors', 'from' => 'not-a-date']))
        ->assertSessionHasErrors('from');

    $this
        ->actingAs($admin)
        ->get(
            route('admin.logs.index', [
                'type' => 'app-errors',
                'from' => '2026-03-09',
                'to' => '2026-03-08',
            ]),
        )
        ->assertSessionHasErrors('to');

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'app-errors', 'level' => 'warning']))
        ->assertSessionHasErrors('level');
});

test('application error view reports an unsupported active channel without exposing source details', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    configureAdminLogsFeatureSource('stderr', 'monolog', 'php://stderr');

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'app-errors']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('appErrors.source.available', false)
            ->where('appErrors.source.channel', 'stderr')
            ->where('appErrors.logs.total', 0)
            ->where('appErrors.logs.data', []),
        );
});

test('admin can choose page size and paginator preserves the selected type', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $submissions = collect(range(1, 12))->map(fn(int $number) => [
        'url' => "https://example.test/$number",
        'succeeded' => true,
        'submitted_at' => now()->subSeconds($number),
        'created_at' => now()->subSeconds($number),
        'updated_at' => now()->subSeconds($number),
    ])->all();
    IndexNowSubmission::insert($submissions);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'indexnow', 'per_page' => 10]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('type', 'indexnow')
            ->where('perPage', 10)
            ->where('logs.data', fn($data) => count($data) === 10)
            ->where('logs.total', 12)
            ->where('logs.last_page', 2)
            ->where('logs.data.0.url', 'https://example.test/1')
            ->where(
                'logs.next_page_url',
                fn(string $url) => str_contains($url, 'type=indexnow') && str_contains($url, 'per_page=10'),
            ),
        );
});

test('admin cannot select an unsupported page size', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['per_page' => 20]))
        ->assertSessionHasErrors('per_page');
});

test('admin can view safe failed job details and fallback job names', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $displayNameUuid = insertAdminFailedJob(
        'default',
        ['displayName' => 'App\\Jobs\\MailJob', 'job' => 'Illuminate\\Queue\\CallQueuedHandler@call', 'private' => 'payload-secret'],
        "RuntimeException: password=secret123, Bearer bearer-secret\n#0 /private/stack-secret.php(10): Handler->run()",
        '2026-12-11 13:20:00',
    );
    $jobFallbackUuid = insertAdminFailedJob(
        'default',
        ['job' => 'App\\Jobs\\FallbackJob'],
        'TypeError: fallback job failed',
        '2026-12-11 13:15:00',
    );
    $unknownJobUuid = insertAdminFailedJob(
        'default',
        [],
        'LogicException: unknown job failed',
        '2026-12-11 13:10:00',
    );
    $longExceptionUuid = insertAdminFailedJob(
        'default',
        ['displayName' => 'App\\Jobs\\LongFailureJob'],
        'RuntimeException: ' . str_repeat('x', 600) . "\n#0 /private/long-stack-secret.php(10)",
        '2026-12-11 13:05:00',
    );

    $response = $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'failed-jobs']));

    $response
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('type', 'failed-jobs')
            ->where('failedJobs.available', true)
            ->where('failedJobs.logs.total', 4)
            ->where('failedJobs.logs.data.0.uuid', $displayNameUuid)
            ->where('failedJobs.logs.data.0.displayName', 'App\\Jobs\\MailJob')
            ->where('failedJobs.logs.data.0.queue', 'default')
            ->where('failedJobs.logs.data.0.connection', 'redis')
            ->where('failedJobs.logs.data.0.failed_at', '2026-12-11 13:20:00')
            ->where('failedJobs.logs.data.0.exceptionPreview', 'RuntimeException: password=[REDACTED], Bearer [REDACTED]')
            ->where('failedJobs.logs.data.1.uuid', $jobFallbackUuid)
            ->where('failedJobs.logs.data.1.displayName', 'App\\Jobs\\FallbackJob')
            ->where('failedJobs.logs.data.2.uuid', $unknownJobUuid)
            ->where('failedJobs.logs.data.2.displayName', '[unknown job]')
            ->where('failedJobs.logs.data.3.uuid', $longExceptionUuid)
            ->where(
                'failedJobs.logs.data.3.exceptionPreview',
                fn(string $preview): bool => mb_strlen($preview) === 500 && mb_substr($preview, -1) === '…',
            )
            ->missing('failedJobs.logs.data.0.exception')
            ->missing('failedJobs.logs.data.0.payload'),
        );

    $response
        ->assertDontSee('secret123')
        ->assertDontSee('bearer-secret')
        ->assertDontSee('stack-secret')
        ->assertDontSee('long-stack-secret')
        ->assertDontSee('payload-secret');
});

test('failed jobs can be filtered and paginated while preserving query parameters', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->travelTo('2026-12-11 13:30:00');

    foreach (range(0, 10) as $number) {
        insertAdminFailedJob(
            'mail',
            ['displayName' => "App\\Jobs\\MailJob{$number}"],
            "RuntimeException: failed {$number}",
            now()->subMinutes($number)->toDateTimeString(),
        );
    }

    insertAdminFailedJob(
        'default',
        ['displayName' => 'App\\Jobs\\DefaultJob'],
        'RuntimeException: default queue failure',
        now()->toDateTimeString(),
    );

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', [
            'type' => 'failed-jobs',
            'queue' => 'mail',
            'per_page' => 10,
            'page' => 2,
        ]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('failedJobs.filters.queue', 'mail')
            ->where('failedJobs.queues', ['default', 'mail'])
            ->where('failedJobs.logs.total', 11)
            ->where('failedJobs.logs.current_page', 2)
            ->where('failedJobs.logs.per_page', 10)
            ->where('failedJobs.logs.data', fn(Collection $data): bool => $data->count() === 1)
            ->where('failedJobs.logs.data.0.displayName', 'App\\Jobs\\MailJob10')
            ->where(
                'failedJobs.logs.prev_page_url',
                fn(string $url): bool => str_contains($url, 'type=failed-jobs')
                    && str_contains($url, 'queue=mail')
                    && str_contains($url, 'per_page=10'),
            ),
        );
});

test('failed job queue filter rejects values that are not available', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    insertAdminFailedJob(
        'default',
        ['displayName' => 'App\\Jobs\\DefaultJob'],
        'RuntimeException: default queue failure',
        now()->toDateTimeString(),
    );

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'failed-jobs', 'queue' => 'missing']))
        ->assertSessionHasErrors('queue');
});

test('empty failed jobs list has no queue options', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'failed-jobs']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('failedJobs.available', true)
            ->where('failedJobs.queues', [])
            ->where('failedJobs.logs.total', 0)
            ->where('failedJobs.logs.data', []),
        );
});

test('failed jobs with invalid payloads are skipped without changing the total', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    insertAdminFailedJob(
        'default',
        ['displayName' => 'App\\Jobs\\ReadableJob'],
        'RuntimeException: readable failure',
        '2026-12-11 13:20:00',
    );

    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'redis',
        'queue' => 'default',
        'payload' => 'not-json',
        'exception' => 'Invalid payload exception',
        'failed_at' => '2026-12-11 13:25:00',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'failed-jobs']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('failedJobs.available', true)
            ->where('failedJobs.logs.total', 2)
            ->where('failedJobs.logs.data', fn(Collection $data): bool => $data->count() === 1)
            ->where('failedJobs.logs.data.0.displayName', 'App\\Jobs\\ReadableJob'),
        );
});

test('failed jobs page is unavailable when the failed jobs table is missing', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    Schema::drop('failed_jobs');

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index', ['type' => 'failed-jobs']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('indexNowFailureCount', 0)
            ->where('failedJobs.available', false)
            ->where('failedJobs.queues', [])
            ->where('failedJobs.logs.total', 0)
            ->where('failedJobs.logs.data', []),
        );
});

test('admin sees the count of failed IndexNow jobs without exception details in page props', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);

    DB::table('failed_jobs')->insert([
        [
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => indexNowFailedJobPayload(IndexNowSubmitJob::class),
            'exception' => 'IndexNow failure details',
            'failed_at' => now(),
        ],
        [
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => indexNowFailedJobPayload('App\\Jobs\\OtherJob'),
            'exception' => 'Another job failure',
            'failed_at' => now(),
        ],
    ]);

    $response = $this
        ->actingAs($admin)
        ->get(route('admin.logs.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('indexNowFailureCount', 1)
            ->missing('indexNowFailures'),
        );

    $response->assertDontSee('IndexNow failure details');
});

test('only admins can access failed IndexNow job details', function () {
    $user = User::factory()->create(['role' => UserRole::Blogger->value]);

    $this
        ->actingAs($user)
        ->getJson(route('admin.logs.indexnow-failures'))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->postJson(route('admin.logs.indexnow-failures.retry', (string) Str::uuid()))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->postJson(route('admin.logs.indexnow-failures.clear'))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->postJson(route('admin.logs.clear'), ['period' => 'day'])
        ->assertForbidden();
});

test('admin can load the latest bounded IndexNow failure details without job payloads', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $failureUuids = [];
    $exceptions = [
        12 => 'IndexNow exception password=private-password, Bearer private-bearer, token=private-token, api_key=private-api-key, secret=private-secret, csrf_token=private-csrf, _token=private-form-token, session_id=private-session, sessionid=private-session, email=user@example.com, ipv4=192.168.1.5, ipv6=2001:db8::1',
        11 => 'Cookie: session=private-cookie; another=private-cookie',
        10 => 'Set-Cookie: session=private-set-cookie; Secure',
        9 => 'form_data={"email":"private@example.com","password":"form-password"}',
        8 => 'request_body={"token":"private-body-token"}',
        7 => 'Authorization: Bearer private-authorization-token',
    ];

    foreach (range(1, 12) as $number) {
        $uuid = (string) Str::uuid();
        $failureUuids[$number] = $uuid;

        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => indexNowFailedJobPayload(IndexNowSubmitJob::class),
            'exception' => $exceptions[$number] ?? "IndexNow exception $number",
            'failed_at' => now()->subSeconds(13 - $number),
        ]);
    }

    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'redis',
        'queue' => 'default',
        'payload' => indexNowFailedJobPayload('App\\Jobs\\OtherJob'),
        'exception' => 'Unrelated job exception',
        'failed_at' => now(),
    ]);

    $response = $this
        ->actingAs($admin)
        ->getJson(route('admin.logs.indexnow-failures'))
        ->assertOk()
        ->assertJsonCount(10, 'failures')
        ->assertJsonPath('failures.0.uuid', $failureUuids[12])
        ->assertJsonPath(
            'failures.0.exceptionPreview',
            'IndexNow exception password=[REDACTED], Bearer [REDACTED], token=[REDACTED], api_key=[REDACTED], secret=[REDACTED], csrf_token=[REDACTED], _token=[REDACTED], session_id=[REDACTED], sessionid=[REDACTED], email=u***@example.com, ipv4=192.168.***.5, ipv6=2001:***:1',
        )
        ->assertJsonPath('failures.1.exceptionPreview', 'Cookie: [REDACTED]')
        ->assertJsonPath('failures.2.exceptionPreview', 'Set-Cookie: [REDACTED]')
        ->assertJsonPath('failures.3.exceptionPreview', 'form_data=[REDACTED]')
        ->assertJsonPath('failures.4.exceptionPreview', 'request_body=[REDACTED]')
        ->assertJsonPath('failures.5.exceptionPreview', 'Authorization: [REDACTED]')
        ->assertJsonPath('failures.9.uuid', $failureUuids[3])
        ->assertJsonMissing(['exception' => 'Unrelated job exception']);

    $failures = $response->json('failures');

    expect($failures[0]['failed_at'])->toBeString();

    foreach ($failures as $failure) {
        expect(array_keys($failure))
            ->toBe(['uuid', 'failed_at', 'exceptionPreview']);
    }
});

test('missing and non-IndexNow failed job UUIDs return not found', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'redis',
        'queue' => 'default',
        'payload' => indexNowFailedJobPayload('App\\Jobs\\OtherJob'),
        'exception' => 'Unrelated job exception',
        'failed_at' => now(),
    ]);

    $this
        ->actingAs($admin)
        ->getJson(route('admin.logs.indexnow-failures'))
        ->assertOk()
        ->assertJsonCount(0, 'failures');

    $this
        ->actingAs($admin)
        ->postJson(route('admin.logs.indexnow-failures.retry', $uuid))
        ->assertNotFound();

    $this
        ->actingAs($admin)
        ->postJson(route('admin.logs.indexnow-failures.retry', (string) Str::uuid()))
        ->assertNotFound();
});

test('admin can retry one failed IndexNow job by UUID', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'sync',
        'queue' => 'default',
        'payload' => indexNowFailedJobPayload(IndexNowSubmitJob::class, new IndexNowSubmitJob),
        'exception' => 'Previous IndexNow failure',
        'failed_at' => now(),
    ]);

    $this
        ->actingAs($admin)
        ->postJson(route('admin.logs.indexnow-failures.retry', $uuid))
        ->assertOk()
        ->assertJson(['retried' => true]);

    $this->assertDatabaseMissing('failed_jobs', ['uuid' => $uuid]);
});

test('admin can clear IndexNow failed jobs without deleting other failed jobs', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $indexNowUuid = (string) Str::uuid();
    $otherUuid = (string) Str::uuid();
    $lookalikeUuid = (string) Str::uuid();
    $lookalikePayload = json_decode(
        indexNowFailedJobPayload(IndexNowSubmitJob::class),
        true,
        flags: JSON_THROW_ON_ERROR,
    );
    $lookalikePayload['displayName'] = 'App\\Jobs\\OtherJob';
    $lookalikePayload['data']['commandName'] = 'App\\Jobs\\OtherJob';

    DB::table('failed_jobs')->insert([
        [
            'uuid' => $indexNowUuid,
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => indexNowFailedJobPayload(IndexNowSubmitJob::class),
            'exception' => 'IndexNow failure',
            'failed_at' => now(),
        ],
        [
            'uuid' => $otherUuid,
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => indexNowFailedJobPayload('App\\Jobs\\OtherJob'),
            'exception' => 'Other job failure',
            'failed_at' => now(),
        ],
        [
            'uuid' => $lookalikeUuid,
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => json_encode($lookalikePayload, JSON_THROW_ON_ERROR),
            'exception' => 'Lookalike job failure',
            'failed_at' => now(),
        ],
    ]);

    $this
        ->actingAs($admin)
        ->postJson(route('admin.logs.indexnow-failures.clear'))
        ->assertOk()
        ->assertJson(['cleared' => 1]);

    $this->assertDatabaseMissing('failed_jobs', ['uuid' => $indexNowUuid]);
    $this->assertDatabaseHas('failed_jobs', ['uuid' => $otherUuid]);
    $this->assertDatabaseHas('failed_jobs', ['uuid' => $lookalikeUuid]);
});

test('admin can clear only IndexNow submissions older than the selected retention period', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->travelTo('2026-01-15 12:00:00');

    $oldSubmission = IndexNowSubmission::create([
        'url' => 'https://example.test/older-than-a-week',
        'succeeded' => true,
        'submitted_at' => '2026-01-08 11:59:59',
    ]);
    $boundarySubmission = IndexNowSubmission::create([
        'url' => 'https://example.test/exactly-a-week-old',
        'succeeded' => true,
        'submitted_at' => '2026-01-08 12:00:00',
    ]);
    $recentSubmission = IndexNowSubmission::create([
        'url' => 'https://example.test/newer-than-a-week',
        'succeeded' => true,
        'submitted_at' => '2026-01-08 12:00:01',
    ]);

    $this
        ->actingAs($admin)
        ->postJson(route('admin.logs.clear'), ['period' => 'week'])
        ->assertOk()
        ->assertJson(['cleared' => 1]);

    $this->assertDatabaseMissing('index_now_submissions', ['id' => $oldSubmission->id]);
    $this->assertDatabaseHas('index_now_submissions', ['id' => $boundarySubmission->id]);
    $this->assertDatabaseHas('index_now_submissions', ['id' => $recentSubmission->id]);
});

test('admin cannot clear IndexNow submissions with an unsupported retention period', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $submission = IndexNowSubmission::create([
        'url' => 'https://example.test/retained',
        'succeeded' => true,
        'submitted_at' => now()->subYear(),
    ]);

    $this
        ->actingAs($admin)
        ->postJson(route('admin.logs.clear'), ['period' => 'forever'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('period');

    $this->assertDatabaseHas('index_now_submissions', ['id' => $submission->id]);
});

test('history retains model identifiers when related records no longer exist', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $submission = IndexNowSubmission::create([
        'url' => 'https://example.test/orphaned',
        'blog_id' => 98765,
        'post_id' => 98766,
        'succeeded' => true,
        'submitted_at' => now(),
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.logs.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('logs.data.0.blog_id', 98765)
            ->where('logs.data.0.post_id', 98766)
            ->where('logs.data.0.blog', null)
            ->where('logs.data.0.post', null)
            ->where('logs.data.0.url', $submission->url),
        );
});

function withAdminLogsFeatureDirectory(Closure $test): mixed
{
    $directory = storage_path('framework/testing/admin-logs-' . Str::uuid());
    File::ensureDirectoryExists($directory);

    try {
        return $test($directory);
    } finally {
        File::deleteDirectory($directory);
    }
}

function writeAdminLogsFeatureFile(string $path, string $contents): void
{
    File::ensureDirectoryExists(dirname($path));
    file_put_contents($path, $contents);
}

function configureAdminLogsFeatureSource(string $channel, string $driver, string $path): void
{
    $channelConfig = ['driver' => $driver];

    if (in_array($driver, ['single', 'daily'], true)) {
        $channelConfig['path'] = $path;
    } else {
        $channelConfig['handler'] = 'stderr';
    }

    config([
        'logging.default' => $channel,
        'logging.channels' => [$channel => $channelConfig],
    ]);
}

function indexNowFailedJobPayload(string $jobClass, ?object $job = null): string
{
    return json_encode([
        'uuid' => (string) Str::uuid(),
        'displayName' => $jobClass,
        'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
        'data' => [
            'commandName' => $jobClass,
            'command' => serialize($job ?? new stdClass),
        ],
    ], JSON_THROW_ON_ERROR);
}

/**
 * @param  array<string, mixed>  $payload
 */
function insertAdminFailedJob(string $queue, array $payload, string $exception, string $failedAt): string
{
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'redis',
        'queue' => $queue,
        'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
        'exception' => $exception,
        'failed_at' => $failedAt,
    ]);

    return $uuid;
}
