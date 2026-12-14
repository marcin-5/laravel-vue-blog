import type { ThemeTranslations } from '@/composables/app/blogger/useThemeSection';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import FormThemeSection from '../FormThemeSection.vue';

vi.mock('@/components/app/blogger/FormColorField.vue', () => ({
    default: {
        name: 'FormColorField',
        props: ['id', 'label', 'modelValue', 'placeholder', 'tooltip', 'error'],
        template: '<div class="form-color-field" :id="id" @click="$emit(\'update:model-value\', \'#ffffff\')">{{ label }}</div>',
    },
}));

vi.mock('@/components/app/blogger/FormSelectField.vue', () => ({
    default: {
        name: 'FormSelectField',
        props: ['id', 'label', 'modelValue', 'options'],
        template: '<div class="form-select-field" :id="id" @click="$emit(\'update:model-value\', \'new-font\')">{{ label }}</div>',
    },
}));

vi.mock('@/components/ui/button', () => ({
    Button: {
        name: 'Button',
        props: ['asChild'],
        template: '<button @click="$emit(\'click\')"><slot /></button>',
    },
}));

vi.mock('@/components/ui/popover', () => ({
    Popover: { template: '<div><slot /></div>' },
    PopoverTrigger: { props: ['asChild'], template: '<slot />' },
    PopoverContent: { template: '<div><slot /></div>' },
}));

vi.mock('@/components/ui/slider', () => ({
    Slider: {
        name: 'Slider',
        props: ['modelValue'],
        template: '<div class="slider" @click="$emit(\'update:model-value\', [110])"></div>',
    },
}));

vi.mock('@/components/ui/tooltip', () => ({
    TooltipButton: {
        name: 'TooltipButton',
        props: ['tooltipContent'],
        emits: ['click'],
        template: '<button class="tooltip-button" @click="$emit(\'click\')"><slot /></button>',
    },
}));

vi.mock('@lucide/vue', () => ({
    ClipboardPaste: { name: 'ClipboardPaste', template: '<div class="paste-icon" />' },
    Copy: { name: 'Copy', template: '<div class="copy-icon" />' },
    Download: { name: 'Download', template: '<div class="download-icon" />' },
    Upload: { name: 'Upload', template: '<div class="upload-icon" />' },
    Settings2: { name: 'Settings2', template: '<div class="settings-icon" />' },
}));

const mockToast = vi.fn();

vi.mock('@/composables/shared/useToast', () => ({
    useToast: () => ({
        toast: mockToast,
    }),
}));

vi.mock('@/composables/app/blogger/useCssVariables', () => ({
    useCssVariables: () => ({
        variables: {
            '--background': '#ffffff',
            '--primary': '#000000',
        },
    }),
}));

const translations: ThemeTranslations = {
    background: 'Background Color',
    backgroundTooltip: 'Tooltip for background',
    primary: 'Primary Color',
    primaryTooltip: 'Tooltip for primary',
    foreground: 'Foreground',
    foregroundTooltip: 'Foreground tooltip',
    primaryForeground: 'Primary Foreground',
    primaryForegroundTooltip: 'Primary Foreground tooltip',
    secondary: 'Secondary',
    secondaryTooltip: 'Secondary tooltip',
    secondaryForeground: 'Secondary Foreground',
    secondaryForegroundTooltip: 'Secondary Foreground tooltip',
    mutedForeground: 'Muted Foreground',
    mutedForegroundTooltip: 'Muted Foreground tooltip',
    border: 'Border',
    borderTooltip: 'Border tooltip',
    link: 'Link',
    linkTooltip: 'Link tooltip',
    linkHover: 'Link Hover',
    linkHoverTooltip: 'Link Hover tooltip',
    breadcrumbLink: 'Breadcrumb Link',
    breadcrumbLinkTooltip: 'Breadcrumb Link tooltip',
    breadcrumbLinkActive: 'Breadcrumb Link Active',
    breadcrumbLinkActiveTooltip: 'Breadcrumb Link Active tooltip',
    card: 'Card',
    cardTooltip: 'Card tooltip',
    fontHeader: 'Header Font',
    fontBody: 'Body Font',
    fontHeaderAlternative: 'Alternative Header Font',
    fontBodyAlternative: 'Alternative Body Font',
    fontNone: 'None',
    fontMotto: 'Motto Font',
    fontExcerpt: 'Excerpt Font',
    fontFooter: 'Footer Font',
    fontScaleCorrection: 'Size correction',
    importTooltip: 'Import Theme',
    exportTooltip: 'Export Theme',
    importSuccess: 'Import successful',
    importError: 'Import failed',
    copyTooltip: 'Copy theme',
    pasteTooltip: 'Paste theme',
    copyError: 'Copy failed',
    copySuccess: 'Copy successful',
    pasteError: 'Paste failed',
    pasteSuccess: 'Paste successful',
};

const baseProps = {
    title: 'Light Theme',
    idPrefix: 'blog-theme-light',
    translations,
    colors: {
        '--background': '#ffffff',
        '--primary': '#000000',
        '--font-header': 'inherit',
    },
};

function mountComponent() {
    return mount(FormThemeSection, {
        props: baseProps,
    });
}

function getFirstEmittedColors(wrapper: ReturnType<typeof mountComponent>) {
    return wrapper.emitted('update:colors')?.[0]?.[0];
}

function mockExportEnvironment() {
    const createObjectURL = vi.fn(() => 'blob:url');
    const revokeObjectURL = vi.fn();

    vi.stubGlobal('URL', {
        createObjectURL,
        revokeObjectURL,
    });

    const anchorElement = document.createElement('a');
    const anchorClick = vi.spyOn(anchorElement, 'click').mockImplementation(() => {});
    const createElementSpy = vi.spyOn(document, 'createElement').mockImplementation((tagName: string) => {
        if (tagName === 'a') {
            return anchorElement;
        }

        return document.createElement(tagName);
    });

    return {
        createObjectURL,
        revokeObjectURL,
        anchorClick,
        restore() {
            createElementSpy.mockRestore();
            vi.unstubAllGlobals();
        },
    };
}

describe('FormThemeSection.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });
    it('renders with correct title', () => {
        const wrapper = mountComponent();

        expect(wrapper.find('h4').text()).toBe('Light Theme');
    });

    it('renders color fields from translations', () => {
        const wrapper = mountComponent();

        const colorFields = wrapper.findAll('.form-color-field');

        expect(colorFields.length).toBeGreaterThan(0);
        expect(colorFields[0].text()).toContain('Primary Color');
    });

    it('emits update:colors when a color field is updated', async () => {
        const wrapper = mountComponent();

        await wrapper.find('.form-color-field').trigger('click');

        expect(wrapper.emitted('update:colors')).toBeTruthy();
        expect(getFirstEmittedColors(wrapper)).toMatchObject({
            '--primary': '#ffffff',
        });
    });

    it('emits update:colors when a font field is updated', async () => {
        const wrapper = mountComponent();

        await wrapper.find('.form-select-field').trigger('click');

        expect(wrapper.emitted('update:colors')).toBeTruthy();
        expect(getFirstEmittedColors(wrapper)).toMatchObject({
            '--font-header': 'new-font',
        });
    });

    it.each(['blog-theme-light', 'blog-theme-dark'])('renders and saves alternative font fields for %s', async (idPrefix) => {
        const wrapper = mount(FormThemeSection, {
            props: {
                ...baseProps,
                idPrefix,
                colors: { ...baseProps.colors, '--font-header-alternative': '__no_alternative_font__' },
            },
        });
        const alternativeHeader = wrapper.find('#' + idPrefix + '-font-header-alternative');
        const alternativeFields = wrapper.findAllComponents({ name: 'FormSelectField' }).slice(-2);

        expect(alternativeHeader.exists()).toBe(true);
        expect(alternativeFields[0].props('options')).toContainEqual({ label: 'None', value: '__no_alternative_font__' });

        await alternativeHeader.trigger('click');

        expect(wrapper.emitted('update:colors')?.[0]?.[0]).toMatchObject({
            '--font-header-alternative': 'new-font',
        });
        expect(wrapper.findAll('.form-select-field')).toHaveLength(8);
    });

    it.each(['blog-theme-light', 'blog-theme-dark'])('provides size popovers for alternative fonts in %s', async (idPrefix) => {
        const wrapper = mount(FormThemeSection, {
            props: {
                ...baseProps,
                idPrefix,
                colors: {
                    ...baseProps.colors,
                    '--header-scale': '1.05',
                    '--body-scale': '0.95',
                },
            },
        });
        const sliders = wrapper.findAllComponents({ name: 'Slider' });

        expect(sliders).toHaveLength(7);
        expect(sliders[0].props('modelValue')).toEqual([105]);
        expect(sliders[1].props('modelValue')).toEqual([95]);
        expect(sliders[5].props('modelValue')).toEqual([105]);
        expect(sliders[6].props('modelValue')).toEqual([95]);

        await sliders[5].trigger('click');
        await sliders[6].trigger('click');

        expect(wrapper.emitted('update:colors')?.[0]?.[0]).toMatchObject({
            '--header-scale': '1.05',
            '--body-scale': '0.95',
            '--header-scale-alternative': '1.1',
        });
        expect(wrapper.emitted('update:colors')?.[1]?.[0]).toMatchObject({
            '--header-scale': '1.05',
            '--body-scale': '0.95',
            '--body-scale-alternative': '1.1',
        });
    });

    it('uses configured alternative font scales without changing the default scales', () => {
        const wrapper = mount(FormThemeSection, {
            props: {
                ...baseProps,
                colors: {
                    ...baseProps.colors,
                    '--header-scale': '1.05',
                    '--body-scale': '0.95',
                    '--header-scale-alternative': '1.12',
                    '--body-scale-alternative': '0.9',
                },
            },
        });
        const sliders = wrapper.findAllComponents({ name: 'Slider' });

        expect(sliders[0].props('modelValue')).toEqual([105]);
        expect(sliders[1].props('modelValue')).toEqual([95]);
        expect(sliders[5].props('modelValue')).toEqual([112]);
        expect(sliders[6].props('modelValue')).toEqual([90]);
    });

    it('exports theme when export button is clicked', async () => {
        const wrapper = mountComponent();
        const exportEnvironment = mockExportEnvironment();

        try {
            const exportButton = wrapper.find('.download-icon').element.closest('button') as HTMLButtonElement | null;

            expect(exportButton).not.toBeNull();

            await exportButton!.click();

            expect(exportEnvironment.createObjectURL).toHaveBeenCalled();
            expect(exportEnvironment.anchorClick).toHaveBeenCalled();
            expect(exportEnvironment.revokeObjectURL).toHaveBeenCalled();
            expect(wrapper.emitted('update:colors')).toBeUndefined();
        } finally {
            exportEnvironment.restore();
        }
    });

    it('copies the current color variant to the clipboard when clicked', async () => {
        const wrapper = mountComponent();
        const clipboard = {
            readText: vi.fn(),
            writeText: vi.fn().mockResolvedValue(undefined),
        };
        vi.stubGlobal('navigator', { clipboard });

        const copyButton = wrapper.find('.copy-icon').element.closest('button') as HTMLButtonElement | null;

        expect(copyButton).not.toBeNull();
        expect(clipboard.readText).not.toHaveBeenCalled();

        await copyButton!.click();

        expect(clipboard.writeText).toHaveBeenCalledWith(JSON.stringify(baseProps.colors, null, 2));
        expect(mockToast).toHaveBeenCalledWith({ title: 'Copy successful', variant: 'default' });
        expect(wrapper.emitted('update:colors')).toBeUndefined();
    });

    it('reports clipboard write failures', async () => {
        const wrapper = mountComponent();
        const clipboard = {
            readText: vi.fn(),
            writeText: vi.fn().mockRejectedValue(new Error('Clipboard unavailable')),
        };
        vi.stubGlobal('navigator', { clipboard });

        await wrapper.find('.copy-icon').element.closest('button')!.click();

        expect(mockToast).toHaveBeenCalledWith({ title: 'Copy failed', variant: 'destructive' });
    });

    it('pastes a valid color map into the current variant when clicked', async () => {
        const wrapper = mountComponent();
        const pastedColors = {
            '--background': '#111111',
            '--font-header': 'var(--font-inter)',
        };
        const clipboard = {
            readText: vi.fn().mockResolvedValue(JSON.stringify(pastedColors)),
            writeText: vi.fn(),
        };
        vi.stubGlobal('navigator', { clipboard });

        const pasteButton = wrapper.find('.paste-icon').element.closest('button') as HTMLButtonElement | null;

        expect(pasteButton).not.toBeNull();
        expect(pasteButton?.hasAttribute('disabled')).toBe(false);
        expect(clipboard.readText).not.toHaveBeenCalled();

        await pasteButton!.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(clipboard.readText).toHaveBeenCalledOnce();
        expect(getFirstEmittedColors(wrapper)).toEqual({ ...baseProps.colors, ...pastedColors });
        expect(mockToast).toHaveBeenCalledWith({ title: 'Paste successful', variant: 'default' });
    });

    it('reports clipboard read failures without changing colors', async () => {
        const wrapper = mountComponent();
        const clipboard = {
            readText: vi.fn().mockRejectedValue(new Error('Clipboard unavailable')),
            writeText: vi.fn(),
        };
        vi.stubGlobal('navigator', { clipboard });

        await wrapper.find('.paste-icon').element.closest('button')!.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(wrapper.emitted('update:colors')).toBeUndefined();
        expect(mockToast).toHaveBeenCalledWith({ title: 'Paste failed', variant: 'destructive' });
    });

    it('reports an unavailable clipboard without changing colors', async () => {
        const wrapper = mountComponent();
        vi.stubGlobal('navigator', {});

        await wrapper.find('.paste-icon').element.closest('button')!.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(wrapper.emitted('update:colors')).toBeUndefined();
        expect(mockToast).toHaveBeenCalledWith({ title: 'Paste failed', variant: 'destructive' });
    });

    it.each([
        ['invalid JSON', '{invalid'],
        ['an array instead of a color map', JSON.stringify(['#ffffff'])],
        ['non-string color values', JSON.stringify({ '--background': 42 })],
    ])('rejects clipboard contents with %s without changing colors', async (_description, clipboardText) => {
        const wrapper = mountComponent();
        const clipboard = {
            readText: vi.fn().mockResolvedValue(clipboardText),
            writeText: vi.fn(),
        };
        vi.stubGlobal('navigator', { clipboard });

        await wrapper.find('.paste-icon').element.closest('button')!.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(wrapper.emitted('update:colors')).toBeUndefined();
        expect(mockToast).toHaveBeenCalledWith({ title: 'Paste failed', variant: 'destructive' });
    });

    it('handles theme import successfully', async () => {
        const wrapper = mountComponent();
        const importedTheme = {
            '--background': '#000000',
            '--primary': '#ffffff',
        };

        const file = new File([JSON.stringify(importedTheme)], 'theme.json', { type: 'application/json' });
        file.text = vi.fn().mockResolvedValue(JSON.stringify(importedTheme));

        const input = wrapper.find('input[type="file"]');

        Object.defineProperty(input.element, 'files', {
            value: [file],
            configurable: true,
        });

        await input.trigger('change');
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(wrapper.emitted('update:colors')).toBeTruthy();
        expect(getFirstEmittedColors(wrapper)).toMatchObject(importedTheme);
        expect(mockToast).toHaveBeenCalledWith({
            title: 'Import successful',
            variant: 'default',
        });
    });
});
