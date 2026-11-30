import { type MarkdownPreviewSection, type PreviewLayout } from '@/types/blog.types';
import { useHttp } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, type Ref } from 'vue';
import { preview as markdownPreview } from '@/routes/markdown';

export function useMarkdownPreview(debounceMs: number = 300): MarkdownPreviewSection {
    const isPreviewMode = ref(false);
    const isFullPreview = ref(false);
    const isPreviewVisible = computed(() => isPreviewMode.value || isFullPreview.value);
    const previewLayout = ref<PreviewLayout>('vertical');
    const previewHtml = ref('');
    const MARKDOWN_RENDER_ERROR_HTML = '<p class="text-error">Error rendering markdown</p>';
    let renderGeneration = 0;
    const http = useHttp<
        {
            content: string;
        },
        { html: string }
    >({ content: '' });

    async function fetchMarkdownPreview(content: string): Promise<string> {
        if (!content) return '';

        try {
            http.content = content;
            const response = await http.post(markdownPreview.url());
            return response.html;
        } catch (error) {
            console.error('Markdown preview fetch error:', error);
            throw new Error('Failed to fetch markdown preview');
        }
    }

    async function renderMarkdown(content: string) {
        const generation = ++renderGeneration;

        if (!content) {
            previewHtml.value = '';
            return;
        }
        try {
            const html = await fetchMarkdownPreview(content);
            if (generation === renderGeneration) {
                previewHtml.value = html;
            }
        } catch (error) {
            console.error('Failed to render markdown:', error);
            if (generation === renderGeneration) {
                previewHtml.value = MARKDOWN_RENDER_ERROR_HTML;
            }
        }
    }

    const debouncedRenderMarkdown = useDebounceFn((content: string) => {
        void renderMarkdown(content);
    }, debounceMs);

    function handleInput(content: string, previewIsVisible: boolean = isPreviewVisible.value) {
        if (!previewIsVisible) {
            debouncedRenderMarkdown.cancel();
            renderGeneration += 1;
            return;
        }

        renderGeneration += 1;
        void debouncedRenderMarkdown(content);
    }

    async function toggleModeAndRender(mode: Ref<boolean>, content: string) {
        mode.value = !mode.value;
        if (mode.value) {
            debouncedRenderMarkdown.cancel();
            await renderMarkdown(content);
        } else if (!isPreviewVisible.value) {
            debouncedRenderMarkdown.cancel();
            renderGeneration += 1;
        }
    }

    async function togglePreview(content: string) {
        await toggleModeAndRender(isPreviewMode, content);
    }

    async function toggleFullPreview(content: string) {
        await toggleModeAndRender(isFullPreview, content);
    }

    function setLayout(layout: PreviewLayout) {
        previewLayout.value = layout;
    }

    return {
        isPreviewMode,
        isFullPreview,
        isPreviewVisible,
        previewLayout,
        previewHtml,
        renderMarkdown,
        togglePreview,
        toggleFullPreview,
        setLayout,
        handleInput,
    };
}
