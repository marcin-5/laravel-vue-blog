import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import AuthFormField from '../AuthFormField.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

function mountField(props: Record<string, unknown> = {}) {
    return mount(AuthFormField, {
        props: {
            id: 'email',
            label: 'Email',
            modelValue: '',
            ...props,
        },
    });
}

let wrapper: ReturnType<typeof mountField>;

describe('AuthFormField.vue', () => {
    it('renders a label bound to the input id and forwards name and type', () => {
        wrapper = mountField({ name: 'email', type: 'email' });

        const label = wrapper.find('label');
        const input = wrapper.find('input');

        expect(label.text()).toBe('Email');
        expect(label.attributes('for')).toBe('email');
        expect(input.attributes('id')).toBe('email');
        expect(input.attributes('name')).toBe('email');
        expect(input.attributes('type')).toBe('email');
    });

    it('shows the error message when provided', () => {
        wrapper = mountField({ error: 'The email field is required.' });

        expect(wrapper.text()).toContain('The email field is required.');
    });

    it('does not render an error message when no error is provided', () => {
        wrapper = mountField();

        expect(wrapper.text()).not.toContain('required');
    });

    it('emits the updated value through v-model', async () => {
        wrapper = mountField();

        await wrapper.find('input').setValue('user@example.com');

        expect(wrapper.emitted('update:modelValue')).toEqual([['user@example.com']]);
    });

    it('renders the label action slot next to the label', () => {
        wrapper = mount(AuthFormField, {
            props: { id: 'password', label: 'Password', modelValue: '' },
            slots: { labelAction: '<a href="/forgot">Forgot?</a>' },
        });

        expect(wrapper.find('a').text()).toBe('Forgot?');
    });
});
