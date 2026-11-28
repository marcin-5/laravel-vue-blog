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
vi.mock('@lucide/vue', () => ({ LoaderCircle: { template: '<span />' } }));
vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, values?: Record<string, unknown>) => (values ? `${key}:${Object.values(values).join(',')}` : key),
    }),
}));

function mountLogsPage() {
    return mount(Logs, {
        props: {
            logs: {
                data: [],
                current_page: 1,
                last_page: 1,
                total: 0,
                prev_page_url: null,
                next_page_url: null,
            },
            type: 'indexnow',
            perPage: 25,
            perPageOptions: [10, 25],
            logTypes: [{ value: 'indexnow', label: 'IndexNow' }],
            indexNowFailureCount: 0,
        },
    });
}

describe('Logs.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        vi.stubGlobal('route', (name: string) => (name === 'admin.logs.clear' ? '/admin/logs/clear' : '/admin/logs'));
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('clears only after confirmation and sends the selected retention period', async () => {
        const confirm = vi.fn(() => true);
        vi.stubGlobal('confirm', confirm);
        mocks.post.mockResolvedValue({ cleared: 2 });

        const wrapper = mountLogsPage();
        await wrapper.get('[data-testid="logs-retention-period"]').setValue('week');
        await wrapper.get('[data-testid="logs-clear-submissions"]').trigger('click');
        await flushPromises();

        expect(confirm).toHaveBeenCalledWith('admin.logs.clear_confirm:admin.logs.retention_periods.week');
        expect(mocks.httpState.period).toBe('week');
        expect(mocks.post).toHaveBeenCalledWith('/admin/logs/clear');
        expect(mocks.reload).toHaveBeenCalledWith();
        expect(wrapper.get('[role="status"]').text()).toContain('admin.logs.clear_success:2');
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
});
