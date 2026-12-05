import { Select } from '@/components/ui/select';
import { clear as clearLogs } from '@/routes/admin/logs';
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
            logTypes: [
                { value: 'indexnow', label: 'IndexNow' },
                { value: 'activity', label: 'Activity' },
            ],
            indexNowFailureCount: 0,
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

        selects[0].vm.$emit('update:modelValue', 'activity');
        selects[1].vm.$emit('update:modelValue', '10');

        expect(mocks.get).toHaveBeenNthCalledWith(
            1,
            expect.any(String),
            { type: 'activity', per_page: 25 },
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
});
