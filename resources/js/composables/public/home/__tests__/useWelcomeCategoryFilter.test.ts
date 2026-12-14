import { beforeEach, describe, expect, it, vi } from 'vitest';

const { routerGet, homeUrl } = vi.hoisted(() => ({
    routerGet: vi.fn(),
    homeUrl: vi.fn(() => '/'),
}));

vi.mock('@inertiajs/vue3', () => ({
    router: {
        get: routerGet,
    },
}));

vi.mock('@/routes', () => ({
    home: { url: homeUrl },
}));

import { toggleCategorySelection, useWelcomeCategoryFilter } from '../useWelcomeCategoryFilter';

describe('useWelcomeCategoryFilter', () => {
    beforeEach(() => {
        routerGet.mockClear();
        homeUrl.mockClear();
    });

    it('toggles a category without mutating the selected ids', () => {
        const selectedIds = [2, 4];

        expect(toggleCategorySelection(selectedIds, 7)).toEqual([2, 4, 7]);
        expect(toggleCategorySelection(selectedIds, 2)).toEqual([4]);
        expect(selectedIds).toEqual([2, 4]);
    });

    it('deduplicates selected ids when adding a category', () => {
        expect(toggleCategorySelection([2, 2, 4], 7)).toEqual([2, 4, 7]);
    });

    it('serializes a selected category and applies the shared visit options', () => {
        const { toggleCategory } = useWelcomeCategoryFilter();

        toggleCategory([2, 4], 7);

        expect(homeUrl).toHaveBeenCalledOnce();
        expect(routerGet).toHaveBeenCalledWith(
            '/',
            { categories: '2,4,7' },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    });

    it('omits the categories query when the last category is removed', () => {
        const { toggleCategory } = useWelcomeCategoryFilter();

        toggleCategory([7], 7);

        expect(routerGet).toHaveBeenCalledWith(
            '/',
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    });

    it('clears the category query through the home route', () => {
        const { clearFilter } = useWelcomeCategoryFilter();

        clearFilter();

        expect(routerGet).toHaveBeenCalledWith(
            '/',
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    });
});
