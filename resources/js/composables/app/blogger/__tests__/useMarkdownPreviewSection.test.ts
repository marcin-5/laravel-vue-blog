import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useMarkdownPreviewSection } from '../useMarkdownPreviewSection';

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

describe('useMarkdownPreviewSection', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        postMock.mockReset();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('initializes with default values', () => {
        const { isPreviewMode, isFullPreview, previewLayout, previewHtml } = useMarkdownPreviewSection();

        expect(isPreviewMode.value).toBe(false);
        expect(isFullPreview.value).toBe(false);
        expect(previewLayout.value).toBe('vertical');
        expect(previewHtml.value).toBe('');
    });

    it('handleInput renders markdown after debounce when preview is visible', async () => {
        vi.useFakeTimers();
        postMock.mockResolvedValueOnce({ html: '<p>Handled</p>' });

        const preview = useMarkdownPreviewSection();
        preview.isPreviewMode.value = true;
        preview.handleInput('# Handled');
        await vi.advanceTimersByTimeAsync(300);

        expect(preview.previewHtml.value).toBe('<p>Handled</p>');
    });

    it('handleInput clears previewHtml when content is empty', async () => {
        vi.useFakeTimers();
        const preview = useMarkdownPreviewSection();
        preview.isPreviewMode.value = true;

        preview.previewHtml.value = 'existing html';
        preview.handleInput('');
        await vi.advanceTimersByTimeAsync(300);

        expect(preview.previewHtml.value).toBe('');
    });

    it('setLayout updates previewLayout', () => {
        const { previewLayout, setLayout } = useMarkdownPreviewSection();

        setLayout('horizontal');
        expect(previewLayout.value).toBe('horizontal');
    });

    it('togglePreview toggles isPreviewMode and renders markdown', async () => {
        postMock.mockResolvedValueOnce({ html: '<p>Preview</p>' });

        const { isPreviewMode, previewHtml, togglePreview } = useMarkdownPreviewSection();
        await togglePreview('# Preview');

        expect(isPreviewMode.value).toBe(true);
        expect(previewHtml.value).toBe('<p>Preview</p>');
    });

    it('toggleFullPreview toggles isFullPreview and renders markdown', async () => {
        postMock.mockResolvedValueOnce({ html: '<p>Full</p>' });

        const { isFullPreview, previewHtml, toggleFullPreview } = useMarkdownPreviewSection();
        await toggleFullPreview('# Full');

        expect(isFullPreview.value).toBe(true);
        expect(previewHtml.value).toBe('<p>Full</p>');
    });

    it('posts to the generated markdown preview route', async () => {
        postMock.mockResolvedValueOnce({ html: '<p>ok</p>' });

        const { togglePreview } = useMarkdownPreviewSection();
        await togglePreview('content');

        expect(postMock).toHaveBeenCalledWith('/markdown/preview');
    });
});
