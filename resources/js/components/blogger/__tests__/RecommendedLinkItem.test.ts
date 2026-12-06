import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import RecommendedLinkItem from '../RecommendedLinkItem.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

const link = {
    id: 1,
    url: 'https://example.com',
    name: 'Example',
    description: 'Desc',
    category_id: null,
    display_order: 0,
};

describe('RecommendedLinkItem.vue', () => {
    it('shows the link name, url and description', () => {
        const wrapper = mount(RecommendedLinkItem, {
            props: { link, isFirst: true, isLast: true, isReordering: false },
        });

        expect(wrapper.get('a').text()).toBe('Example');
        expect(wrapper.get('a').attributes('href')).toBe('https://example.com');
        expect(wrapper.text()).toContain('Desc');
    });

    it('disables move up for the first link and move down for the last link', () => {
        const wrapper = mount(RecommendedLinkItem, {
            props: { link, isFirst: true, isLast: false, isReordering: false },
        });
        const [moveUp, moveDown] = wrapper.findAll('button');

        expect(moveUp.attributes('disabled')).toBeDefined();
        expect(moveDown.attributes('disabled')).toBeUndefined();
    });

    it('emits move, edit and delete events', async () => {
        const wrapper = mount(RecommendedLinkItem, {
            props: { link, isFirst: false, isLast: false, isReordering: false },
        });
        const buttons = wrapper.findAll('button');

        await buttons[0].trigger('click');
        await buttons[2].trigger('click');
        await buttons[3].trigger('click');

        expect(wrapper.emitted('move')).toEqual([[-1]]);
        expect(wrapper.emitted('edit')).toHaveLength(1);
        expect(wrapper.emitted('delete')).toHaveLength(1);
    });
});
