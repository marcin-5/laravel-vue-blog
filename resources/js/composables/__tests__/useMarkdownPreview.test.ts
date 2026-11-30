import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useMarkdownPreview } from '../useMarkdownPreview';

// Mock Inertia useHttp hook
const postMock = vi.fn();
vi.mock('@inertiajs/vue3', () => ({
    useHttp: () => ({
        post: postMock,
    }),
}));

vi.mock('@/routes/markdown', () => ({
    preview: { url: vi.fn(() => '/markdown/preview') },
}));

describe('useMarkdownPreview', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        postMock.mockReset();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('initializes with default values', () => {
        const { isPreviewMode, isFullPreview, previewLayout, previewHtml } = useMarkdownPreview();

        expect(isPreviewMode.value).toBe(false);
        expect(isFullPreview.value).toBe(false);
        expect(previewLayout.value).toBe('vertical');
        expect(previewHtml.value).toBe('');
    });

    it('setLayout updates previewLayout', () => {
        const { previewLayout, setLayout } = useMarkdownPreview();

        setLayout('horizontal');
        expect(previewLayout.value).toBe('horizontal');

        setLayout('vertical');
        expect(previewLayout.value).toBe('vertical');
    });

    it('renderMarkdown sets previewHtml to empty string when content is empty', () => {
        const { previewHtml, renderMarkdown } = useMarkdownPreview();

        previewHtml.value = 'some previous html';
        renderMarkdown('');

        expect(previewHtml.value).toBe('');
    });

    it('renderMarkdown fetches and sets previewHtml on success', async () => {
        postMock.mockResolvedValueOnce({ html: '<p>Hello</p>' });

        const { previewHtml, renderMarkdown } = useMarkdownPreview();
        await renderMarkdown('# Hello');

        expect(previewHtml.value).toBe('<p>Hello</p>');
    });

    it('renderMarkdown sets error html on fetch failure', async () => {
        const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => {});
        postMock.mockRejectedValueOnce(new Error('Network error'));

        const { previewHtml, renderMarkdown } = useMarkdownPreview();
        await renderMarkdown('# Hello');

        expect(previewHtml.value).toBe('<p class="text-error">Error rendering markdown</p>');
        expect(consoleSpy).toHaveBeenCalled();
        consoleSpy.mockRestore();
    });

    it('togglePreview toggles isPreviewMode and renders markdown when enabled', async () => {
        postMock.mockResolvedValueOnce({ html: '<p>Content</p>' });

        const { isPreviewMode, previewHtml, togglePreview } = useMarkdownPreview();

        expect(isPreviewMode.value).toBe(false);
        await togglePreview('# Content');

        expect(isPreviewMode.value).toBe(true);
        expect(previewHtml.value).toBe('<p>Content</p>');
    });

    it('togglePreview toggles isPreviewMode off without rendering', () => {
        const { isPreviewMode, togglePreview } = useMarkdownPreview();

        isPreviewMode.value = true;
        togglePreview('# Content');

        expect(isPreviewMode.value).toBe(false);
        expect(postMock).not.toHaveBeenCalled();
    });

    it('toggleFullPreview toggles isFullPreview and renders markdown when enabled', async () => {
        postMock.mockResolvedValueOnce({ html: '<p>Full</p>' });

        const { isFullPreview, previewHtml, toggleFullPreview } = useMarkdownPreview();

        await toggleFullPreview('# Full');

        expect(isFullPreview.value).toBe(true);
        expect(previewHtml.value).toBe('<p>Full</p>');
    });

    it('toggleFullPreview toggles isFullPreview off without rendering', () => {
        const { isFullPreview, toggleFullPreview } = useMarkdownPreview();

        isFullPreview.value = true;
        toggleFullPreview('# Full');

        expect(isFullPreview.value).toBe(false);
        expect(postMock).not.toHaveBeenCalled();
    });

    it('posts to the generated markdown preview route', async () => {
        postMock.mockResolvedValueOnce({ html: '<p>ok</p>' });

        const { renderMarkdown } = useMarkdownPreview();
        await renderMarkdown('content');

        expect(postMock).toHaveBeenCalledWith('/markdown/preview');
    });

    it('handleInput renders markdown after debounce', async () => {
        vi.useFakeTimers();
        postMock.mockResolvedValueOnce({ html: '<p>Debounced</p>' });

        const preview = useMarkdownPreview();
        preview.isPreviewMode.value = true;
        preview.handleInput('# Debounced');
        await vi.advanceTimersByTimeAsync(300);

        expect(preview.previewHtml.value).toBe('<p>Debounced</p>');
    });

    it('handleInput clears previewHtml when content is empty', async () => {
        vi.useFakeTimers();
        const preview = useMarkdownPreview();
        preview.isPreviewMode.value = true;

        preview.previewHtml.value = 'existing html';
        preview.handleInput('');
        await vi.advanceTimersByTimeAsync(300);

        expect(preview.previewHtml.value).toBe('');
    });

    it('does not render input while both preview modes are closed', async () => {
        vi.useFakeTimers();

        const { handleInput } = useMarkdownPreview();
        handleInput('# Hidden');
        await vi.advanceTimersByTimeAsync(300);

        expect(postMock).not.toHaveBeenCalled();
    });

    it('cancels a pending input render when the last preview mode closes', async () => {
        vi.useFakeTimers();
        postMock.mockResolvedValueOnce({ html: '<p>Initial</p>' });

        const preview = useMarkdownPreview();
        await preview.togglePreview('# Initial');
        preview.handleInput('# Pending');
        await preview.togglePreview('# Pending');
        await vi.advanceTimersByTimeAsync(300);

        expect(postMock).toHaveBeenCalledTimes(1);
    });

    it('does not let an older render overwrite the latest result', async () => {
        let resolveOld!: (value: { html: string }) => void;
        let resolveNew!: (value: { html: string }) => void;
        postMock
            .mockImplementationOnce(() => new Promise((resolve) => { resolveOld = resolve; }))
            .mockImplementationOnce(() => new Promise((resolve) => { resolveNew = resolve; }));

        const preview = useMarkdownPreview();
        const oldRender = preview.renderMarkdown('# Old');
        const newRender = preview.renderMarkdown('# New');

        resolveNew({ html: '<p>New</p>' });
        await newRender;
        resolveOld({ html: '<p>Old</p>' });
        await oldRender;

        expect(preview.previewHtml.value).toBe('<p>New</p>');
    });

    it('renders input changes while the full preview is visible', async () => {
        vi.useFakeTimers();
        postMock.mockResolvedValueOnce({ html: '<p>Fullscreen</p>' });

        const preview = useMarkdownPreview();
        preview.isFullPreview.value = true;
        preview.handleInput('# Fullscreen');
        await vi.advanceTimersByTimeAsync(300);

        expect(preview.previewHtml.value).toBe('<p>Fullscreen</p>');
        expect(postMock).toHaveBeenCalledTimes(1);
    });
});
