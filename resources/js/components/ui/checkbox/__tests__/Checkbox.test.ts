import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import Checkbox from '../Checkbox.vue';

describe('Checkbox.vue', () => {
    it('emits a model update when checked and reflects the new state', async () => {
        const wrapper = mount(Checkbox, { props: { modelValue: false } });

        await wrapper.get('[role="checkbox"]').trigger('click');

        expect(wrapper.emitted('update:modelValue')).toEqual([[true]]);

        await wrapper.setProps({ modelValue: true });

        expect(wrapper.get('[role="checkbox"]').attributes('data-state')).toBe('checked');
    });

    it('does not emit updates while disabled', async () => {
        const wrapper = mount(Checkbox, { props: { disabled: true, modelValue: false } });

        await wrapper.get('[role="checkbox"]').trigger('click');

        expect(wrapper.emitted('update:modelValue')).toBeUndefined();
        expect(wrapper.get('[role="checkbox"]').attributes('data-state')).toBe('unchecked');
    });

    it('merges a custom class with the base classes', () => {
        const wrapper = mount(Checkbox, { props: { class: 'custom-checkbox', modelValue: false } });
        const control = wrapper.get('[role="checkbox"]');

        expect(control.classes()).toContain('custom-checkbox');
        expect(control.classes()).toContain('peer');
    });
});