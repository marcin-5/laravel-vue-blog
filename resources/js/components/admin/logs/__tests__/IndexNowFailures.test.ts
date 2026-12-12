import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import IndexNowFailures from '../IndexNowFailures.vue';

const mocks = vi.hoisted(() => ({
    get: vi.fn(),
    post: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    useHttp: () => ({
        get: mocks.get,
        post: mocks.post,
    }),
}));

vi.mock('@/routes/admin/logs', () => ({
    index: { url: vi.fn(() => '/admin/logs/indexnow-failures') },
}));

vi.mock('@/routes/admin/logs/indexnow-failures', () => ({
    clear: { url: vi.fn(() => '/admin/logs/indexnow-failures/clear') },
    retry: { url: vi.fn(({ uuid }: { uuid: string }) => `/admin/logs/indexnow-failures/${uuid}/retry`) },
}));

vi.mock('@/components/ui/tooltip', () => ({
    Tooltip: { template: '<div><slot /></div>' },
    TooltipContent: { template: '<div role="tooltip"><slot /></div>' },
    TooltipProvider: { template: '<div><slot /></div>' },
    TooltipTrigger: { template: '<div><slot /></div>' },
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, values?: Record<string, unknown>) => (values ? `${key}:${values.count ?? values.cleared ?? values.uuid}` : key),
    }),
}));

const failure = {
    uuid: 'b048f9de-a82d-40d4-a336-bdbe51ddadc2',
    failed_at: '2026-11-27T23:20:43.000000Z',
    exceptionPreview: 'Permission denied while creating the IndexNow key file.',
};
const rawException = 'IndexNowSubmitJob stack frame with private-token\n'.repeat(1000);
const originalClipboard = navigator.clipboard;

describe('IndexNowFailures.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    afterEach(() => {
        if (originalClipboard) {
            Object.defineProperty(navigator, 'clipboard', { configurable: true, value: originalClipboard });
        } else {
            Reflect.deleteProperty(navigator, 'clipboard');
        }

        vi.unstubAllGlobals();
    });

    it('does not render a failure signal or fetch details when there are no failed jobs', () => {
        const wrapper = mount(IndexNowFailures, { props: { failureCount: 0 } });

        expect(wrapper.find('[data-testid="indexnow-failure-signal"]').exists()).toBe(false);
        expect(mocks.get).not.toHaveBeenCalled();
    });

    it('loads details only after the administrator expands the failure signal', async () => {
        let resolveRequest!: (response: { failures: (typeof failure)[] }) => void;
        mocks.get.mockReturnValue(new Promise((resolve) => (resolveRequest = resolve)));

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 1 } });

        expect(mocks.get).not.toHaveBeenCalled();
        await wrapper.get('[data-testid="indexnow-failures-toggle"]').trigger('click');

        expect(mocks.get).toHaveBeenCalledWith('/admin/logs/indexnow-failures');
        expect(wrapper.text()).toContain('admin.logs.indexnow_loading');

        resolveRequest({ failures: [failure] });
        await flushPromises();

        expect(wrapper.text()).toContain(failure.exceptionPreview);
    });

    it('shows an error when failure details cannot be loaded', async () => {
        mocks.get.mockRejectedValue(new Error('Request failed'));

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 1 } });
        await wrapper.get('[data-testid="indexnow-failures-toggle"]').trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain('admin.logs.indexnow_load_failed');
    });

    it('retries only the selected failed job and removes it from the displayed list', async () => {
        mocks.get.mockResolvedValue({ failures: [failure] });
        mocks.post.mockResolvedValue({ retried: true });

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 2 } });
        await wrapper.get('[data-testid="indexnow-failures-toggle"]').trigger('click');
        await flushPromises();
        await wrapper.get(`[data-testid="indexnow-retry-${failure.uuid}"]`).trigger('click');
        await flushPromises();

        expect(mocks.post).toHaveBeenCalledWith(`/admin/logs/indexnow-failures/${failure.uuid}/retry`);
        expect(wrapper.text()).not.toContain(failure.exceptionPreview);
        expect(wrapper.get('[data-testid="indexnow-failure-count"]').text()).toContain(':1');
    });

    it('keeps the failed job visible and reports an error when retry fails', async () => {
        mocks.get.mockResolvedValue({ failures: [failure] });
        mocks.post.mockRejectedValue(new Error('Retry failed'));

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 1 } });
        await wrapper.get('[data-testid="indexnow-failures-toggle"]').trigger('click');
        await flushPromises();
        await wrapper.get(`[data-testid="indexnow-retry-${failure.uuid}"]`).trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain('admin.logs.indexnow_retry_failed');
        expect(wrapper.text()).toContain(failure.exceptionPreview);
    });

    it('clears only IndexNow failure logs after confirmation', async () => {
        const confirm = vi.fn(() => true);
        vi.stubGlobal('confirm', confirm);
        mocks.post.mockResolvedValue({ cleared: 1 });

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 1 } });
        await wrapper.get('[data-testid="indexnow-clear-failures"]').trigger('click');
        await flushPromises();

        expect(confirm).toHaveBeenCalledWith('admin.logs.indexnow_clear_confirm');
        expect(mocks.post).toHaveBeenCalledWith('/admin/logs/indexnow-failures/clear');
        expect(wrapper.text()).toContain('admin.logs.indexnow_cleared:1');
    });

    it('does not clear IndexNow failure logs when the administrator cancels confirmation', async () => {
        vi.stubGlobal(
            'confirm',
            vi.fn(() => false),
        );

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 1 } });
        await wrapper.get('[data-testid="indexnow-clear-failures"]').trigger('click');

        expect(mocks.post).not.toHaveBeenCalled();
        expect(wrapper.find('[data-testid="indexnow-failure-signal"]').exists()).toBe(true);
    });

    it('keeps the failure signal visible when clearing failed jobs is unsuccessful', async () => {
        vi.stubGlobal(
            'confirm',
            vi.fn(() => true),
        );
        mocks.post.mockRejectedValue(new Error('Clear failed'));

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 1 } });
        await wrapper.get('[data-testid="indexnow-clear-failures"]').trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain('admin.logs.indexnow_clear_failed');
        expect(wrapper.find('[data-testid="indexnow-failure-signal"]').exists()).toBe(true);
    });

    it('renders and copies only the exception preview and shows the diagnostic tooltip', async () => {
        const clipboardWriteText = vi.fn().mockResolvedValue(undefined);
        Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText: clipboardWriteText } });
        mocks.get.mockResolvedValue({ failures: [{ ...failure, exception: rawException }] });

        const wrapper = mount(IndexNowFailures, { props: { failureCount: 1 } });
        await wrapper.get('[data-testid="indexnow-failures-toggle"]').trigger('click');
        await flushPromises();
        await wrapper.get(`[data-testid="indexnow-copy-${failure.uuid}"]`).trigger('click');

        expect(clipboardWriteText).toHaveBeenCalledWith(failure.exceptionPreview);
        expect(wrapper.text()).toContain('admin.logs.indexnow_copied');
        expect(wrapper.text()).toContain(failure.exceptionPreview);
        expect(wrapper.text()).not.toContain(rawException);
        expect(wrapper.get('[data-testid="indexnow-preview-tooltip"]').text()).toBe(`admin.logs.indexnow_preview_help:${failure.uuid}`);

        const preview = wrapper.get(`[data-testid="indexnow-preview-${failure.uuid}"]`);
        expect(preview.text().trimEnd()).toBe(failure.exceptionPreview);
        expect(preview.classes()).toContain('max-h-64');
        expect(preview.classes()).toContain('overflow-auto');
    });
});
