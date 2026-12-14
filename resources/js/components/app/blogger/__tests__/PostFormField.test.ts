import PostFormField from '@/components/app/blogger/PostFormField.vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

describe('PostFormField', () => {
    it('shows saved values in textarea fields', () => {
        const wrapper = mount(PostFormField, {
            props: {
                id: 'post-excerpt',
                label: 'Excerpt',
                modelValue: 'Saved excerpt',
                type: 'textarea',
            },
        });

        expect((wrapper.find('textarea').element as HTMLTextAreaElement).value).toBe('Saved excerpt');
    });
});