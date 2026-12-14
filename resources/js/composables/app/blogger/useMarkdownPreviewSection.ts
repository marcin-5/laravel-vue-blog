import { useMarkdownPreview } from '@/composables/app/blogger/useMarkdownPreview';
import type { MarkdownPreviewSection } from '@/types/blog.types';

export type { MarkdownPreviewSection };

export function useMarkdownPreviewSection(): MarkdownPreviewSection {
    return useMarkdownPreview();
}
