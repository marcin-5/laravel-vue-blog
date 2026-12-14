import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import FormSubmitActions from '../FormSubmitActions.vue';

vi.mock('@/components/ui/button', () => ({
    Button: {
        name: 'Button',
        props: ['disabled', 'type', 'variant'],
        template: '<button :disabled="disabled" :type="type"><slot /></button>',
    },
}));

const translations = {
    cancel: 'Cancel',
    create: 'Create',
    save: 'Save',
    apply: 'Apply',
    creating: 'Creating',
    saving: 'Saving',
};

describe('FormSubmitActions.vue', () => {
    it('hides apply in create mode', () => {
        const wrapper = mount(FormSubmitActions, {
            props: { isEdit: false, isProcessing: false, translations },
        });

        expect(wrapper.text()).toContain('Create');
        expect(wrapper.text()).not.toContain('Apply');
    });

    it('disables save and apply and shows the saving label while processing', () => {
        const wrapper = mount(FormSubmitActions, {
            props: { isEdit: true, isProcessing: true, translations },
        });
        const buttons = wrapper.findAll('button');

        expect(buttons[0].text()).toBe('Saving');
        expect(buttons[0].attributes('disabled')).toBeDefined();
        expect(buttons[1].text()).toBe('Apply');
        expect(buttons[1].attributes('disabled')).toBeDefined();
        expect(buttons[2].attributes('disabled')).toBeUndefined();
    });
});
