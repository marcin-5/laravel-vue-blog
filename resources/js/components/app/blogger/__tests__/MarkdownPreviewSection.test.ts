import MarkdownPreviewSection from '@/components/app/blogger/MarkdownPreviewSection.vue';
import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

const translations = {
    cancel: 'Cancel',
    create: 'Create',
    save: 'Save',
    exitPreview: 'Exit preview',
    markdownLabel: 'Markdown',
    previewLabel: 'Preview',
    previewModeTitle: 'Preview mode',
    horizontalLayout: 'Horizontal',
    verticalLayout: 'Vertical',
    closePreview: 'Close preview',
    preview: 'Preview',
    fullPreview: 'Full preview',
    splitView: 'Split view',
    decreaseRows: 'Decrease textarea rows',
    increaseRows: 'Increase textarea rows',
    decreasePreviewHeight: 'Decrease preview height',
    increasePreviewHeight: 'Increase preview height',
};

function mountSection(previewLayout: 'vertical' | 'horizontal', isFullPreview = false) {
    return mount(MarkdownPreviewSection, {
        props: {
            id: 'landing-markdown',
            storageKey: 'blog.landing_content',
            label: 'Content',
            modelValue: '# Hello',
            isPreviewMode: true,
            isFullPreview,
            previewLayout,
            previewHtml: '<h1>Hello</h1>',
            translations,
        },
    });
}

function stubResizeObserver(height: number) {
    let resize: ResizeObserverCallback;

    vi.stubGlobal('ResizeObserver', class {
        constructor(private readonly callback: ResizeObserverCallback) {}

        observe() {
            this.callback([{ contentRect: { height } } as ResizeObserverEntry], this as unknown as ResizeObserver);
            resize = this.callback;
        }

        disconnect() {}
    });

    return (newHeight: number) => {
        resize([{ contentRect: { height: newHeight } } as ResizeObserverEntry], {} as ResizeObserver);
    };
}

describe('MarkdownPreviewSection', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });
    it('shows the label of the layout the button switches to', async () => {
        const wrapper = mountSection('vertical');

        const layoutButton = wrapper.findAll('button').find((button) => button.text() === 'Horizontal');
        expect(layoutButton).toBeDefined();

        await wrapper.setProps({ previewLayout: 'horizontal' });

        expect(wrapper.findAll('button').some((button) => button.text() === 'Vertical')).toBe(true);
        expect(wrapper.findAll('button').some((button) => button.text() === 'Horizontal')).toBe(false);
    });

    it('emits the typed value with the input event so the preview renders the latest text', async () => {
        const wrapper = mountSection('vertical');

        await wrapper.find('#landing-markdown').setValue('**bold**');

        expect(wrapper.emitted('input')).toEqual([['**bold**']]);
    });

    it('shows preview actions in the header beside the preview label', () => {
        const wrapper = mountSection('vertical');
        const previewHeader = wrapper.find('h3').element.parentElement;

        expect(previewHeader?.textContent).toContain('Preview');
        expect(previewHeader?.textContent).toContain('Full preview');
        expect(previewHeader?.textContent).toContain('Horizontal');
        expect(previewHeader?.querySelectorAll('button')).toHaveLength(4);
    });

    it('shows preview height controls in both layouts', () => {
        for (const layout of ['vertical', 'horizontal'] as const) {
            const wrapper = mountSection(layout);

            expect(wrapper.findAll('button').some((button) => button.attributes('aria-label') === 'Increase preview height')).toBe(true);
            expect(wrapper.findAll('button').some((button) => button.attributes('aria-label') === 'Decrease preview height')).toBe(true);
            wrapper.unmount();
        }
    });

    it('does not stretch the editor to the preview height in vertical layout', () => {
        const wrapper = mountSection('vertical');
        const layoutContainer = wrapper.find('.markdown-preview-pane').element.parentElement;

        expect(layoutContainer?.classList.contains('items-start')).toBe(true);
        expect(layoutContainer?.classList.contains('items-stretch')).toBe(false);
    });

    it('adjusts the visible preview height in both layouts', async () => {
        for (const layout of ['vertical', 'horizontal'] as const) {
            stubResizeObserver(300);
            const wrapper = mountSection(layout);
            await nextTick();
            const previewPane = wrapper.find('.markdown-preview-pane');

            expect((previewPane.element as HTMLElement).style.height).toBe('300px');

            await wrapper.find('button[aria-label="Decrease preview height"]').trigger('click');
            expect((previewPane.element as HTMLElement).style.height).toBe('276px');

            await wrapper.find('button[aria-label="Increase preview height"]').trigger('click');
            expect((previewPane.element as HTMLElement).style.height).toBe('300px');

            wrapper.unmount();
        }
    });

    it('does not change preview height when the editor row count changes', async () => {
        const resizeEditor = stubResizeObserver(300);
        const wrapper = mountSection('vertical');
        await nextTick();
        const textarea = wrapper.find('textarea').element as HTMLTextAreaElement;
        const initialRows = textarea.rows;

        await wrapper.find('button[aria-label="Increase textarea rows"]').trigger('click');
        await nextTick();
        resizeEditor(324);
        await nextTick();

        expect(textarea.rows).toBe(initialRows + 1);
        expect((wrapper.find('.markdown-preview-pane').element as HTMLElement).style.height).toBe('300px');

        await wrapper.find('button[aria-label="Decrease textarea rows"]').trigger('click');
        await nextTick();
        resizeEditor(300);
        await nextTick();

        expect(textarea.rows).toBe(initialRows);
        expect((wrapper.find('.markdown-preview-pane').element as HTMLElement).style.height).toBe('300px');

        wrapper.unmount();
    });

    it('provides visible tooltip content for preview height controls', () => {
        const wrapper = mountSection('vertical');
        const increaseButton = wrapper.find('button[aria-label="Decrease preview height"]');

        expect(increaseButton.attributes('title')).toBe('Decrease preview height');
    });

    it('keeps the preview toggle available in the editor header', async () => {
        const wrapper = mountSection('vertical');

        await wrapper.findAll('button').find((button) => button.text() === 'Close preview')?.trigger('click');

        expect(wrapper.emitted('togglePreview')).toEqual([['# Hello']]);
    });

    it('emits the opposite layout when the layout button is clicked', async () => {
        const wrapper = mountSection('vertical');

        await wrapper.findAll('button').find((button) => button.text() === 'Horizontal')?.trigger('click');

        expect(wrapper.emitted('setLayout')).toEqual([['horizontal']]);
    });

    it('updates the layout label in the full preview', async () => {
        const wrapper = mountSection('vertical', true);

        expect(document.body.textContent).toContain('Horizontal');

        await wrapper.setProps({ previewLayout: 'horizontal' });

        expect(document.body.textContent).toContain('Vertical');

        wrapper.unmount();
    });
});
