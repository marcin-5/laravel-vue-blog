import type { Category } from '@/types/blog.types';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import CategorySelector from '../CategorySelector.vue';

const categories = [
    { id: 1, name: 'News' },
    { id: 2, name: 'Travel' },
    { id: 3, name: 'Tech' },
] as unknown as Category[];

const mountSelector = (selectedCategories: number[] = []) =>
    mount(CategorySelector, { props: { categories, selectedCategories } });

describe('CategorySelector.vue', () => {
    it('marks only the selected categories as checked', () => {
        const wrapper = mountSelector([2]);
        const checkboxes = wrapper.findAll('[role="checkbox"]');

        expect(checkboxes).toHaveLength(categories.length);
        expect(checkboxes.map((checkbox) => checkbox.attributes('aria-checked'))).toEqual(['false', 'true', 'false']);
    });

    it('emits the selection with a category added when it is checked', async () => {
        const wrapper = mountSelector([1]);

        await wrapper.findAll('[role="checkbox"]')[2].trigger('click');

        expect(wrapper.emitted('update:selectedCategories')?.[0]).toEqual([[1, 3]]);
    });

    it('emits the selection with a category removed when it is unchecked', async () => {
        const wrapper = mountSelector([1, 2]);

        await wrapper.findAll('[role="checkbox"]')[0].trigger('click');

        expect(wrapper.emitted('update:selectedCategories')?.[0]).toEqual([[2]]);
    });
});
