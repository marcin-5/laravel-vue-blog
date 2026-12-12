import { Select } from '@/components/ui/select';
import type { FailedJobsPage } from '@/types/admin.types';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import FailedJobsView from '../FailedJobsView.vue';

vi.mock('@inertiajs/vue3', () => ({
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
}));

vi.mock('@/components/ui/select', async () => {
    const { defineComponent } = await import('vue');

    return {
        Select: defineComponent({
            // eslint-disable-next-line vue/no-reserved-component-names
            name: 'Select',
            props: ['modelValue'],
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
    useI18n: () => ({ t: (key: string) => key }),
}));

const failedJobsPage: FailedJobsPage = {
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

function mountFailedJobsView(page = failedJobsPage) {
    return mount(FailedJobsView, { props: { page } });
}

describe('FailedJobsView.vue', () => {
    it('renders only the safe failed job fields and its exception preview', () => {
        const wrapper = mountFailedJobsView();

        expect(wrapper.find('table').exists()).toBe(true);
        expect(wrapper.text()).toContain('failed-job-uuid');
        expect(wrapper.text()).toContain('App\\Jobs\\ExampleJob');
        expect(wrapper.text()).toContain('redis');
        expect(wrapper.text()).toContain('RuntimeException: safe preview');
        expect(wrapper.text()).not.toContain('admin.logs.failed_no_jobs');
    });

    it('renders the queue filter only when queues are available', () => {
        const wrapper = mountFailedJobsView({
            ...failedJobsPage,
            queues: [],
            logs: { ...failedJobsPage.logs, data: [], total: 0 },
        });

        expect(wrapper.findComponent(Select).exists()).toBe(false);
        expect(wrapper.text()).toContain('admin.logs.failed_no_jobs');
    });

    it('emits the selected queue filter', () => {
        const wrapper = mountFailedJobsView({
            ...failedJobsPage,
            queues: ['default', 'mail'],
        });

        wrapper.findComponent(Select).vm.$emit('update:modelValue', 'queue:mail');

        expect(wrapper.emitted('filtersChanged')).toEqual([['mail']]);
    });

    it('renders pagination links from the current page', () => {
        const wrapper = mountFailedJobsView({
            ...failedJobsPage,
            logs: {
                ...failedJobsPage.logs,
                current_page: 2,
                last_page: 3,
                prev_page_url: 'https://example.test/admin/logs?page=1',
                next_page_url: 'https://example.test/admin/logs?page=3',
            },
        });

        expect(wrapper.find('a[href="https://example.test/admin/logs?page=1"]').exists()).toBe(true);
        expect(wrapper.find('a[href="https://example.test/admin/logs?page=3"]').exists()).toBe(true);
    });

    it('shows an unavailable state without a failed jobs table', () => {
        const wrapper = mountFailedJobsView({
            ...failedJobsPage,
            available: false,
            queues: [],
            logs: { ...failedJobsPage.logs, data: [], total: 0 },
        });

        expect(wrapper.get('[role="status"]').text()).toContain('admin.logs.failed_unavailable');
        expect(wrapper.find('table').exists()).toBe(false);
        expect(wrapper.findComponent(Select).exists()).toBe(false);
    });
});