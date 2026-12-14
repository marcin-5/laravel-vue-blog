import type { ThemeTranslations } from '@/composables/app/blogger/useThemeSection';
import { useToast } from '@/composables/shared/useToast';
import type { BlogTheme, ThemeColors } from '@/types/blog.types';

interface ThemeTransferProps {
    colors?: ThemeColors;
    idPrefix: string;
    translations: ThemeTranslations;
}

const IMPORT_ERROR_FALLBACK = 'Import failed';
const IMPORT_SUCCESS_FALLBACK = 'Import successful';
const COPY_ERROR_FALLBACK = 'Clipboard copy failed';
const COPY_SUCCESS_FALLBACK = 'Theme copied to clipboard';
const PASTE_ERROR_FALLBACK = 'Clipboard content is invalid or unavailable';
const PASTE_SUCCESS_FALLBACK = 'Theme pasted successfully';
const THEME_FILE_EXTENSION = '.json';

export function useThemeTransfer(props: ThemeTransferProps, emit: (event: 'update:colors', value: ThemeColors) => void) {
    const { toast } = useToast();

    function resolveThemeVariant(): 'light' | 'dark' {
        return props.idPrefix.includes('light') ? 'light' : 'dark';
    }

    function isThemeColors(value: unknown): value is ThemeColors {
        return typeof value === 'object' && value !== null && !Array.isArray(value) && Object.values(value).every((color) => typeof color === 'string');
    }

    function isBlogTheme(value: unknown): value is BlogTheme {
        return (
            typeof value === 'object' &&
            value !== null &&
            !Array.isArray(value) &&
            ('light' in value || 'dark' in value) &&
            ((value as BlogTheme).light === undefined || isThemeColors((value as BlogTheme).light)) &&
            ((value as BlogTheme).dark === undefined || isThemeColors((value as BlogTheme).dark))
        );
    }

    function normalizeImportedTheme(theme: unknown): ThemeColors {
        if (isBlogTheme(theme)) {
            const variant = resolveThemeVariant();
            return theme[variant] ?? (variant === 'light' ? theme.dark : theme.light) ?? {};
        }

        if (isThemeColors(theme)) {
            return theme;
        }

        throw new Error('Invalid theme format');
    }

    function mergeColors(colors: ThemeColors): ThemeColors {
        return {
            ...(props.colors ?? {}),
            ...colors,
        };
    }

    function notify(message: string | undefined, fallback: string, variant: 'default' | 'destructive'): void {
        toast({
            title: message || fallback,
            variant,
        });
    }

    function buildExportFileName(): string {
        const variant = resolveThemeVariant();
        const date = new Date().toISOString().split('T')[0];
        return `blog-theme-${variant}-${date}${THEME_FILE_EXTENSION}`;
    }

    function exportTheme(): void {
        const serializedTheme = JSON.stringify(props.colors ?? {}, null, 2);
        const blob = new Blob([serializedTheme], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = buildExportFileName();
        link.click();

        URL.revokeObjectURL(url);
    }

    async function copyTheme(): Promise<void> {
        try {
            await navigator.clipboard.writeText(JSON.stringify(props.colors ?? {}, null, 2));
            notify(props.translations.copySuccess, COPY_SUCCESS_FALLBACK, 'default');
        } catch {
            notify(props.translations.copyError, COPY_ERROR_FALLBACK, 'destructive');
        }
    }

    async function pasteTheme(): Promise<void> {
        try {
            const clipboardText = await navigator.clipboard.readText();
            const parsedTheme: unknown = JSON.parse(clipboardText);

            if (!isThemeColors(parsedTheme)) {
                notify(props.translations.pasteError, PASTE_ERROR_FALLBACK, 'destructive');
                return;
            }

            emit('update:colors', mergeColors(parsedTheme));
            notify(props.translations.pasteSuccess, PASTE_SUCCESS_FALLBACK, 'default');
        } catch {
            notify(props.translations.pasteError, PASTE_ERROR_FALLBACK, 'destructive');
        }
    }

    async function handleImport(event: Event): Promise<void> {
        const input = event.target as HTMLInputElement;
        const file = input.files?.[0];

        if (!file) {
            return;
        }

        try {
            const fileContent = await file.text();
            const parsedTheme = JSON.parse(fileContent);

            const importedColors = normalizeImportedTheme(parsedTheme);
            emit('update:colors', mergeColors(importedColors));
            notify(props.translations.importSuccess, IMPORT_SUCCESS_FALLBACK, 'default');
        } catch {
            notify(props.translations.importError, IMPORT_ERROR_FALLBACK, 'destructive');
        } finally {
            input.value = '';
        }
    }

    return { resolveThemeVariant, exportTheme, copyTheme, pasteTheme, handleImport };
}
