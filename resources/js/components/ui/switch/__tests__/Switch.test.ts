import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { defineComponent, ref } from 'vue';
import Switch from '../Switch.vue';

const SwitchWithModel = defineComponent({
    components: { Switch },
    setup() {
        const enabled = ref(false);

        return { enabled };
    },
    template: '<Switch v-model="enabled" aria-label="Enable option" />',
});

describe('Switch.vue', () => {
    it('updates its v-model and checked state when clicked', async () => {
        const wrapper = mount(SwitchWithModel);
        const control = wrapper.get('[role="switch"]');

        expect(control.attributes('data-state')).toBe('unchecked');

        await control.trigger('click');

        expect(control.attributes('data-state')).toBe('checked');
    });

    it('emits controlled model updates and reflects the updated prop', async () => {
        const wrapper = mount(Switch, { props: { modelValue: false } });

        await wrapper.get('[role="switch"]').trigger('click');

        expect(wrapper.emitted('update:modelValue')).toEqual([[true]]);

        await wrapper.setProps({ modelValue: true });

        expect(wrapper.get('[role="switch"]').attributes('data-state')).toBe('checked');
    });

    it('does not emit updates while disabled', async () => {
        const wrapper = mount(Switch, { props: { disabled: true, modelValue: false } });

        await wrapper.get('[role="switch"]').trigger('click');

        expect(wrapper.emitted('update:modelValue')).toBeUndefined();
        expect(wrapper.get('[role="switch"]').attributes('data-state')).toBe('unchecked');
    });

    it('merges a custom class with the base classes', () => {
        const wrapper = mount(Switch, { props: { class: 'custom-switch', modelValue: false } });
        const control = wrapper.get('[role="switch"]');

        expect(control.classes()).toContain('custom-switch');
        expect(control.classes()).toContain('peer');
    });
});