import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import FormSelectField from '../FormSelectField.vue';

vi.mock('@/components/shared/forms/InputError.vue', () => ({
    default: { props: ['message'], template: '<span />' },
}));

vi.mock('@/components/ui/select', () => ({
    Select: {
        props: ['modelValue'],
        template: "<button @click=\"$emit('update:model-value', '2')\"><slot /></button>",
    },
    SelectContent: { template: '<div><slot /></div>' },
    SelectItem: { template: '<div class="select-item"><slot /></div>' },
    SelectTrigger: { template: '<div><slot /></div>' },
    SelectValue: { template: '<div class="select-value"><slot /></div>' },
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

describe('FormSelectField.vue', () => {
    it('previews each font option and the selected font when enabled', () => {
        const wrapper = mount(FormSelectField, {
            props: {
                id: 'font',
                label: 'Font',
                modelValue: 'var(--font-inter)',
                options: [{ value: 'var(--font-inter)', label: 'Inter' }],
                fontPreview: true,
            },
        });

        expect(wrapper.find('.select-value').attributes('style')).toContain('font-family: var(--font-inter)');
        expect(wrapper.find('.select-item').attributes('style')).toContain('font-family: var(--font-inter)');
    });

    it('emits the original selected option value', async () => {
        const wrapper = mount(FormSelectField, {
            props: {
                id: 'entity',
                label: 'Entity',
                modelValue: 1,
                options: [
                    { value: 1, label: 'One' },
                    { value: 2, label: 'Two' },
                ],
            },
        });

        await wrapper.get('button').trigger('click');

        expect(wrapper.emitted('update:modelValue')).toEqual([[2]]);
    });
});
