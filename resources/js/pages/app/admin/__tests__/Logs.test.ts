import { Input } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import { clear as clearLogs } from '@/routes/admin/logs';
import type { ApplicationErrorsPage, PaginatedSubmissions } from '@/types/admin.types';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Logs from '../Logs.vue';

const mocks = vi.hoisted(() => ({
    post: vi.fn(),
    get: vi.fn(),
    reload: vi.fn(),
    httpState: { period: '' },
}));

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');

    return {
        Head: { template: '<span />' },
        Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
        router: { get: mocks.get, reload: mocks.reload },
        useHttp: (data: { period?: string } = {}) => {
            const state = reactive({ period: data.period ?? 'month', post: mocks.post });
            mocks.httpState = state;

            return state;
        },
    };
});

vi.mock('@/layouts/AppLayout.vue', () => ({ default: { template: '<main><slot /></main>' } }));
vi.mock('@/components/admin/IndexNowFailures.vue', () => ({ default: { template: '<div />' } }));
vi.mock('@/components/ui/button', () => ({ Button: { template: '<button><slot /></button>' } }));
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
vi.mock('@lucide/vue', () => ({ LoaderCircle: { template: '<span />' } }));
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

function mountLogsPage(type = 'indexnow', appErrors?: ApplicationErrorsPage) {
    return mount(Logs, {
        props: {
            logs: emptySubmissions,
            type,
            perPage: 25,
            perPageOptions: [10, 25],
            logTypes: [
                { value: 'indexnow', label: 'IndexNow' },
                { value: 'app-errors', label: 'Application errors' },
            ],
            indexNowFailureCount: 0,
            appErrors,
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

    it('clears only after confirmation and sends the selected retention period', async () => {
        const confirm = vi.fn(() => true);
        vi.stubGlobal('confirm', confirm);
        mocks.post.mockResolvedValue({ cleared: 2 });

        const wrapper = mountLogsPage();
        wrapper.findAllComponents(Select)[2].vm.$emit('update:modelValue', 'week');
        await wrapper.get('[data-testid="logs-clear-submissions"]').trigger('click');
        await flushPromises();

        expect(confirm).toHaveBeenCalledWith('admin.logs.clear_confirm:admin.logs.retention_periods.week');
        expect(mocks.httpState.period).toBe('week');
        expect(mocks.post).toHaveBeenCalledWith(clearLogs.url());
        expect(mocks.reload).toHaveBeenCalledWith();
        expect(wrapper.get('[role="status"]').text()).toContain('admin.logs.clear_success:2');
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

    it('does not send a clear request when confirmation is cancelled', async () => {
        vi.stubGlobal(
            'confirm',
            vi.fn(() => false),
        );

        const wrapper = mountLogsPage();
        await wrapper.get('[data-testid="logs-clear-submissions"]').trigger('click');

        expect(mocks.post).not.toHaveBeenCalled();
        expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    });

    it('shows an error when clearing submissions fails', async () => {
        vi.stubGlobal(
            'confirm',
            vi.fn(() => true),
        );
        mocks.post.mockRejectedValue(new Error('Request failed'));

        const wrapper = mountLogsPage();
        await wrapper.get('[data-testid="logs-clear-submissions"]').trigger('click');
        await flushPromises();

        expect(wrapper.get('[role="alert"]').text()).toContain('admin.logs.clear_failed');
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
