import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import FormCheckboxField from '../FormCheckboxField.vue';

vi.mock('@/components/shared/forms/InputError.vue', () => ({
    default: { props: ['message'], template: '<span />' },
}));

vi.mock('@/components/ui/checkbox', () => ({
    Checkbox: {
        props: ['modelValue'],
        template: "<button type=\"button\" :data-checked=\"String(modelValue)\" @click=\"$emit('update:model-value', !modelValue)\" />",
    },
}));

vi.mock('@/components/ui/label', () => ({
    Label: { template: '<label><slot /></label>' },
}));

describe('FormCheckboxField.vue', () => {
    it('reflects the parent v-model value', () => {
        const wrapper = mount(FormCheckboxField, {
            props: {
                id: 'published',
                label: 'Published',
                modelValue: true,
            },
        });

        expect(wrapper.get('button').attributes('data-checked')).toBe('true');
    });

    it('emits update:modelValue with a boolean when toggled', async () => {
        const wrapper = mount(FormCheckboxField, {
            props: {
                id: 'published',
                label: 'Published',
                modelValue: false,
            },
        });

        await wrapper.get('button').trigger('click');

        expect(wrapper.emitted('update:modelValue')).toEqual([[true]]);
    });
});
