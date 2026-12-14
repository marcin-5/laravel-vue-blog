import StatsSwitcher from '@/components/app/shared/StatsSwitcher.vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

const options = [
    { value: 'blog-posts', label: 'Blog & posts' },
    { value: 'audience', label: 'Audience' },
];

describe('StatsSwitcher', () => {
    it('emits the value of the clicked option', async () => {
        const wrapper = mount(StatsSwitcher, {
            props: { options, modelValue: 'blog-posts' },
        });

        const audienceButton = wrapper.findAll('button').find((button) => button.text() === 'Audience')!;
        await audienceButton.trigger('click');

        expect(wrapper.emitted('update:modelValue')).toEqual([['audience']]);
    });

    it('highlights the active option', () => {
        const wrapper = mount(StatsSwitcher, {
            props: { options, modelValue: 'audience' },
        });

        const [blogButton, audienceButton] = wrapper.findAll('button');

        expect(audienceButton.classes()).toContain('bg-accent');
        expect(blogButton.classes()).not.toContain('bg-accent');
    });
});
