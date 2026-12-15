import FailedJobsView from '@/components/app/admin/logs/FailedJobsView.vue';
import IndexNowLogs from '@/components/app/admin/logs/IndexNowLogs.vue';
import NewsletterMailView from '@/components/app/admin/logs/NewsletterMailView.vue';
import { Input } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import type {
    ApplicationErrorsPage,
    FailedJobsPage,
    FailedMailJobsSource,
    MailLogFilters,
    NewsletterMailSource,
    PaginatedSubmissions,
} from '@/types/admin.types';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Logs from '../Logs.vue';

const mocks = vi.hoisted(() => ({
    get: vi.fn(),
}));

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');

    return {
        Head: { template: '<span />' },
        Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
        router: { get: mocks.get },
        useHttp: (data: { period?: string } = {}) => reactive({ period: data.period ?? 'month' }),
    };
});

vi.mock('@/layouts/AppLayout.vue', () => ({ default: { template: '<main><slot /></main>' } }));
vi.mock('@/components/app/admin/logs/IndexNowFailures.vue', () => ({ default: { template: '<div />' } }));
vi.mock('@/components/ui/select', async () => {
    const { defineComponent } = await import('vue');

    return {
        Select: defineComponent({
            // eslint-disable-next-line vue/no-reserved-component-names
            name: 'Select',
            props: ['modelValue', 'disabled'],
            emits: ['update:modelValue'],
            template: '<div><slot /></div>',
        }),
        SelectContent: defineComponent({ template: '<div><slot /></div>' }),
        SelectItem: defineComponent({
            props: ['value'],
            template: '<div><slot /></div>',
        }),
        SelectTrigger: defineComponent({
            inheritAttrs: false,
            template: '<button v-bind="$attrs"><slot /></button>',
        }),
        SelectValue: defineComponent({ template: '<span><slot /></span>' }),
    };
});
vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, values?: Record<string, unknown>) => {
            if (key === 'admin.logs.source_unavailable') {
                return `Active channel is ${values?.channel} — a file cannot be read. Set LOG_CHANNEL=single or daily to view errors here.`;
            }

            if (key === 'admin.logs.limited_scope') {
                return 'Showing at most the 500 newest entries in the inspected range (up to 7 days for daily).';
            }

            return values ? `${key}:${Object.values(values).join(',')}` : key;
        },
    }),
}));

const emptySubmissions: PaginatedSubmissions = {
    data: [],
    current_page: 1,
    last_page: 1,
    total: 0,
    prev_page_url: null,
    next_page_url: null,
};

const defaultApplicationErrors: ApplicationErrorsPage = {
    source: { available: true, channel: 'single' },
    filters: { date_mode: 'preset', days: 1, from: '2026-12-11', to: '2026-12-11', level: 'all' },
    logs: {
        data: [
            {
                timestamp: '2026-12-11 12:00:00',
                level: 'critical',
                message: 'Example application failure',
                method: 'POST',
                path: '/admin/logs',
                correlation_id: 'request-123',
            },
        ],
        current_page: 1,
        last_page: 1,
        total: 1,
        prev_page_url: null,
        next_page_url: null,
    },
};

const defaultFailedJobs: FailedJobsPage = {
    available: true,
    filters: { queue: null },
    queues: ['default'],
    logs: {
        data: [
            {
                uuid: 'failed-job-uuid',
                displayName: 'App\\Jobs\\ExampleJob',
                queue: 'default',
                connection: 'redis',
                failed_at: '2026-12-11 13:15:00',
                exceptionPreview: 'RuntimeException: safe preview',
            },
        ],
        current_page: 1,
        last_page: 1,
        total: 1,
        prev_page_url: null,
        next_page_url: null,
    },
};

const defaultNewsletter: NewsletterMailSource = {
    available: true,
    logs: {
        data: [{ sent_at: '2026-12-11 13:15:00', blogName: 'Example blog', postTitle: 'Newsletter issue' }],
        current_page: 1,
        last_page: 2,
        total: 11,
        prev_page_url: null,
        next_page_url: '/admin/logs?type=mail&newsletter_page=2&failed_mail_page=1',
    },
};

const defaultFailedMailJobs: FailedMailJobsSource = {
    available: true,
    logs: {
        data: [
            {
                uuid: 'mail-failure-uuid',
                jobType: 'App\\Jobs\\SendNewsletterNotification',
                failed_at: '2026-12-11 13:20:00',
                queue: 'mail',
                connection: 'redis',
                exceptionClass: 'RuntimeException',
                exceptionPreview: 'RuntimeException: safe preview',
            },
        ],
        current_page: 1,
        last_page: 2,
        total: 11,
        prev_page_url: null,
        next_page_url: '/admin/logs?type=mail&newsletter_page=1&failed_mail_page=2',
    },
};

function mountLogsPage(
    type = 'indexnow',
    appErrors?: ApplicationErrorsPage,
    failedJobs?: FailedJobsPage,
    newsletter?: NewsletterMailSource,
    failedMailJobs?: FailedMailJobsSource,
    filters?: MailLogFilters,
) {
    return mount(Logs, {
        props: {
            logs: emptySubmissions,
            type,
            perPage: 25,
            perPageOptions: [10, 25],
            logTypes: [
                { value: 'indexnow', label: 'IndexNow' },
                { value: 'app-errors', label: 'Application errors' },
                { value: 'failed-jobs', label: 'Failed jobs' },
                { value: 'mail', label: 'Newsletter and mail' },
            ],
            indexNowFailureCount: 0,
            appErrors,
            failedJobs,
            newsletter,
            failedMailJobs,
            filters,
        },
    });
}

describe('Logs.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('updates filters from select values and keeps page size numeric', () => {
        const wrapper = mountLogsPage();
        const selects = wrapper.findAllComponents(Select);

        selects[0].vm.$emit('update:modelValue', 'app-errors');
        selects[1].vm.$emit('update:modelValue', '10');

        expect(mocks.get).toHaveBeenNthCalledWith(
            1,
            expect.any(String),
            { type: 'app-errors', per_page: 25 },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
        expect(mocks.get).toHaveBeenNthCalledWith(
            2,
            expect.any(String),
            { type: 'indexnow', per_page: 10 },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
    });

    it('switches between the IndexNow and application error views by type', () => {
        const indexNowPage = mountLogsPage('indexnow');

        expect(indexNowPage.findComponent(IndexNowLogs).exists()).toBe(true);
        expect(indexNowPage.find('[data-testid="application-error-view"]').exists()).toBe(false);

        const applicationErrorPage = mountLogsPage('app-errors', defaultApplicationErrors);

        expect(applicationErrorPage.findComponent(IndexNowLogs).exists()).toBe(false);
        expect(applicationErrorPage.find('[data-testid="application-error-view"]').exists()).toBe(true);
    });

    it('renders mail history and preserves its filters when changing page size', () => {
        const filters: MailLogFilters = {
            jobType: 'App\\Jobs\\SendPrivateMessageNotification',
            from: '2026-12-01',
            to: '2026-12-11',
        };
        const wrapper = mountLogsPage('mail', undefined, undefined, defaultNewsletter, defaultFailedMailJobs, filters);

        expect(wrapper.findComponent(NewsletterMailView).exists()).toBe(true);

        wrapper.findAllComponents(Select)[1].vm.$emit('update:modelValue', '10');

        expect(mocks.get).toHaveBeenCalledWith(
            expect.any(String),
            {
                type: 'mail',
                per_page: 10,
                jobType: 'App\\Jobs\\SendPrivateMessageNotification',
                from: '2026-12-01',
                to: '2026-12-11',
            },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );

        wrapper.findComponent(NewsletterMailView).vm.$emit('filtersChanged', {
            jobType: null,
            from: '2026-12-10',
            to: null,
        });

        expect(mocks.get).toHaveBeenLastCalledWith(
            expect.any(String),
            { type: 'mail', per_page: 25, from: '2026-12-10' },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
    });

    it('renders the failed jobs view and preserves its queue when changing page size', () => {
        const filteredFailedJobs: FailedJobsPage = {
            ...defaultFailedJobs,
            filters: { queue: 'mail' },
        };
        const wrapper = mountLogsPage('failed-jobs', undefined, filteredFailedJobs);

        expect(wrapper.findComponent(FailedJobsView).exists()).toBe(true);

        wrapper.findAllComponents(Select)[1].vm.$emit('update:modelValue', '10');

        expect(mocks.get).toHaveBeenCalledWith(
            expect.any(String),
            { type: 'failed-jobs', per_page: 10, queue: 'mail' },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
    });

    it('renders the limited application error view with both severity levels selected by default', () => {
        const wrapper = mountLogsPage('app-errors', defaultApplicationErrors);

        expect(wrapper.find('[data-testid="application-error-view"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('500 newest entries');
        expect(wrapper.text()).toContain('Example application failure');
        expect(wrapper.text()).toContain('admin.logs.correlation_id');
        expect(wrapper.findAllComponents(Select)[2].props('modelValue')).toBe('preset');
        expect(wrapper.findAllComponents(Select)[3].props('modelValue')).toBe('1');
        expect(wrapper.findAllComponents(Select)[4].props('modelValue')).toBe('all');
        expect(wrapper.find('[data-testid="logs-clear-submissions"]').exists()).toBe(false);
    });

    it('does not show a correlation identifier column when no identifiers are available', () => {
        const errorsWithoutCorrelation: ApplicationErrorsPage = {
            ...defaultApplicationErrors,
            logs: {
                ...defaultApplicationErrors.logs,
                data: [{ ...defaultApplicationErrors.logs.data[0], correlation_id: null }],
            },
        };
        const wrapper = mountLogsPage('app-errors', errorsWithoutCorrelation);

        expect(wrapper.text()).not.toContain('admin.logs.correlation_id');
    });

    it('shows the active non-file channel and the LOG_CHANNEL configuration hint', () => {
        const unavailableErrors: ApplicationErrorsPage = {
            ...defaultApplicationErrors,
            source: { available: false, channel: 'stderr' },
            logs: { ...defaultApplicationErrors.logs, data: [], total: 0 },
        };
        const wrapper = mountLogsPage('app-errors', unavailableErrors);

        expect(wrapper.get('[role="status"]').text()).toContain('Active channel is stderr');
        expect(wrapper.get('[role="status"]').text()).toContain('LOG_CHANNEL=single or daily');
        expect(wrapper.get('[data-testid="application-error-view"]').text()).not.toContain('admin.logs.no_app_errors');
        expect(wrapper.text()).not.toContain('admin.logs.clear_title');
    });

    it('sends severity and date filter changes through the Inertia visit', () => {
        const customRangeApplicationErrors: ApplicationErrorsPage = {
            ...defaultApplicationErrors,
            filters: { ...defaultApplicationErrors.filters, date_mode: 'custom' },
        };
        const wrapper = mountLogsPage('app-errors', customRangeApplicationErrors);

        wrapper.findAllComponents(Select)[3].vm.$emit('update:modelValue', 'error');
        wrapper.findAllComponents(Input)[0].vm.$emit('update:modelValue', '2026-12-10');

        expect(mocks.get).toHaveBeenNthCalledWith(
            1,
            expect.any(String),
            { type: 'app-errors', per_page: 25, date_mode: 'custom', days: 1, from: '2026-12-11', to: '2026-12-11', level: 'error' },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
        expect(mocks.get).toHaveBeenNthCalledWith(
            2,
            expect.any(String),
            { type: 'app-errors', per_page: 25, date_mode: 'custom', days: 1, from: '2026-12-10', to: '2026-12-11', level: 'all' },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
    });

    it('sends the selected preset and preserves the current dates when switching to a custom range', () => {
        const wrapper = mountLogsPage('app-errors', defaultApplicationErrors);
        const selects = wrapper.findAllComponents(Select);

        selects[3].vm.$emit('update:modelValue', '3');
        selects[2].vm.$emit('update:modelValue', 'custom');

        expect(mocks.get).toHaveBeenNthCalledWith(
            1,
            expect.any(String),
            { type: 'app-errors', per_page: 25, date_mode: 'preset', days: 3, from: '', to: '', level: 'all' },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
        expect(mocks.get).toHaveBeenNthCalledWith(
            2,
            expect.any(String),
            { type: 'app-errors', per_page: 25, date_mode: 'custom', days: 1, from: '2026-12-11', to: '2026-12-11', level: 'all' },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
    });

    it('preserves a custom date range and severity when changing page size', () => {
        const customRangeApplicationErrors: ApplicationErrorsPage = {
            ...defaultApplicationErrors,
            filters: {
                date_mode: 'custom',
                days: 3,
                from: '2026-12-09',
                to: '2026-12-11',
                level: 'critical',
            },
        };
        const wrapper = mountLogsPage('app-errors', customRangeApplicationErrors);

        wrapper.findAllComponents(Select)[1].vm.$emit('update:modelValue', '10');

        expect(mocks.get).toHaveBeenCalledWith(
            expect.any(String),
            {
                type: 'app-errors',
                per_page: 10,
                date_mode: 'custom',
                days: 3,
                from: '2026-12-09',
                to: '2026-12-11',
                level: 'critical',
            },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
    });
});
