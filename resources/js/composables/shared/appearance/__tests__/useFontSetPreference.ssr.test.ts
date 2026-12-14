// @vitest-environment node

import { afterEach, describe, expect, it, vi } from 'vitest';
import { useFontSetPreference } from '../useFontSetPreference';

describe('useFontSetPreference during SSR', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('does not access localStorage when window is unavailable', () => {
        const getItem = vi.fn();
        const setItem = vi.fn();
        vi.stubGlobal('localStorage', { getItem, setItem } as unknown as Storage);

        const preference = useFontSetPreference('blog', 7);
        preference.value = true;

        expect(getItem).not.toHaveBeenCalled();
        expect(setItem).not.toHaveBeenCalled();
    });
});