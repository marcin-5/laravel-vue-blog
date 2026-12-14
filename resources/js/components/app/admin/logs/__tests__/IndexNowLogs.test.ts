import { Select } from '@/components/ui/select';
import { clear as clearLogs } from '@/routes/admin/logs';
import type { PaginatedSubmissions } from '@/types/admin.types';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import IndexNowLogs from '../IndexNowLogs.vue';

const mocks = vi.hoisted(() => ({
    post: vi.fn(),
    reload: vi.fn(),
    httpState: { period: '' },
}));

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');

    return {
        Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
        router: { reload: mocks.reload },
        useHttp: (data: { period?: string } = {}) => {
            const state = reactive({ period: data.period ?? 'month', post: mocks.post });
            mocks.httpState = state;

            return state;
        },
    };
});

vi.mock('@/components/app/admin/logs/IndexNowFailures.vue', () => ({ default: { template: '<div />' } }));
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

const emptySubmissions: PaginatedSubmissions = {
    data: [],
    current_page: 1,
    last_page: 1,
    total: 0,
    prev_page_url: null,
    next_page_url: null,
};

const submissionsPage: PaginatedSubmissions = {
    data: [
        {
            id: 1,
            submitted_at: '2026-12-11T12:00:00Z',
            succeeded: true,
            http_status: 200,
            error_message: null,
            blog_id: 1,
            blog: { id: 1, name: 'Example blog' },
            post_id: 2,
            post: { id: 2, title: 'Example post' },
            url: 'https://example.com/example-post',
        },
    ],
    current_page: 2,
    last_page: 3,
    total: 3,
    prev_page_url: 'https://example.com/admin/logs?page=1',
    next_page_url: 'https://example.com/admin/logs?page=3',
};

function mountIndexNowLogs(logs: PaginatedSubmissions = emptySubmissions) {
    return mount(IndexNowLogs, {
        props: {
            logs,
            failureCount: 0,
        },
    });
}

describe('IndexNowLogs.vue', () => {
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

        const wrapper = mountIndexNowLogs();
        wrapper.findAllComponents(Select)[0].vm.$emit('update:modelValue', 'week');
        await wrapper.get('[data-testid="logs-clear-submissions"]').trigger('click');
        await flushPromises();

        expect(confirm).toHaveBeenCalledWith('admin.logs.clear_confirm:admin.logs.retention_periods.week');
        expect(mocks.httpState.period).toBe('week');
        expect(mocks.post).toHaveBeenCalledWith(clearLogs.url());
        expect(mocks.reload).toHaveBeenCalledWith();
        expect(wrapper.get('[role="status"]').text()).toContain('admin.logs.clear_success:2');
    });

    it('renders submission rows with result, blog, post and url', () => {
        const wrapper = mountIndexNowLogs(submissionsPage);

        expect(wrapper.find('table').exists()).toBe(true);
        expect(wrapper.text()).toContain('admin.logs.success');
        expect(wrapper.text()).toContain('HTTP 200');
        expect(wrapper.text()).toContain('Example blog');
        expect(wrapper.text()).toContain('Example post');
        expect(wrapper.text()).toContain('https://example.com/example-post');
        expect(wrapper.text()).not.toContain('admin.logs.no_data');
    });

    it('shows the empty state when there are no submissions', () => {
        const wrapper = mountIndexNowLogs(emptySubmissions);

        expect(wrapper.get('tbody').text()).toContain('admin.logs.no_data');
    });

    it('renders pagination links only when previous and next pages exist', () => {
        const wrapper = mountIndexNowLogs(submissionsPage);

        expect(wrapper.text()).toContain('3 · 2 / 3');
        expect(wrapper.find('a[href="https://example.com/admin/logs?page=1"]').exists()).toBe(true);
        expect(wrapper.find('a[href="https://example.com/admin/logs?page=3"]').exists()).toBe(true);
    });

    it('hides pagination links when there is no adjacent page', () => {
        const wrapper = mountIndexNowLogs(emptySubmissions);

        expect(wrapper.find('a').exists()).toBe(false);
    });

    it('does not send a clear request when confirmation is cancelled', async () => {
        vi.stubGlobal(
            'confirm',
            vi.fn(() => false),
        );

        const wrapper = mountIndexNowLogs();
        await wrapper.get('[data-testid="logs-clear-submissions"]').trigger('click');

        expect(mocks.post).not.toHaveBeenCalled();
        expect(mocks.reload).not.toHaveBeenCalled();
        expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    });

    it('shows an error when clearing submissions fails', async () => {
        vi.stubGlobal(
            'confirm',
            vi.fn(() => true),
        );
        mocks.post.mockRejectedValue(new Error('Request failed'));

        const wrapper = mountIndexNowLogs();
        await wrapper.get('[data-testid="logs-clear-submissions"]').trigger('click');
        await flushPromises();

        expect(wrapper.get('[role="alert"]').text()).toContain('admin.logs.clear_failed');
        expect(mocks.reload).not.toHaveBeenCalled();
    });
});
