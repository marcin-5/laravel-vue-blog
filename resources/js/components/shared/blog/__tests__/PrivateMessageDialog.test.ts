import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import PrivateMessageDialog from '../PrivateMessageDialog.vue';

const mocks = vi.hoisted(() => ({
    forms: [] as any[],
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (_key: string, fallback?: string) => fallback ?? _key }),
}));

vi.mock('@inertiajs/vue3', () => ({
    useForm: vi.fn((data) => {
        const form = reactive({
            ...data,
            errors: {},
            processing: false,
            clearErrors: vi.fn(),
            post: vi.fn(),
            reset: vi.fn(),
            transform: vi.fn((callback) => {
                form.post.mockImplementation((url: string, options: Record<string, unknown>) => {
                    form.lastPayload = callback(form);
                    form.lastUrl = url;
                    form.lastOptions = options;
                });

                return form;
            }),
        });

        mocks.forms.push(form);

        return form;
    }),
}));

describe('PrivateMessageDialog.vue', () => {
    it('updates the email notification model and submits its value', async () => {
        const wrapper = mount(PrivateMessageDialog, {
            props: { open: true, storeUrl: '/private-messages' },
            global: {
                stubs: {
                    Button: { template: '<button v-bind="$attrs"><slot /></button>' },
                    Dialog: { template: '<div><slot /></div>' },
                    DialogContent: { template: '<div><slot /></div>' },
                    DialogDescription: { template: '<div><slot /></div>' },
                    DialogFooter: { template: '<div><slot /></div>' },
                    DialogHeader: { template: '<div><slot /></div>' },
                    DialogTitle: { template: '<div><slot /></div>' },
                    Input: {
                        props: ['modelValue'],
                        emits: ['update:modelValue'],
                        template:
                            '<input v-bind="$attrs" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
                    },
                    Label: { template: '<label><slot /></label>' },
                    Textarea: {
                        props: ['modelValue'],
                        emits: ['update:modelValue'],
                        template:
                            '<textarea v-bind="$attrs" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
                    },
                },
            },
        });
        const form = mocks.forms.at(-1);

        await wrapper.get('[role="checkbox"]').trigger('click');

        expect(form.email_notifications).toBe(false);

        await wrapper.get('#private-message-subject').setValue('A subject');
        await wrapper.get('#private-message-content').setValue('A message');
        await wrapper.get('form').trigger('submit');

        expect(form.lastUrl).toBe('/private-messages');
        expect(form.lastPayload.email_notifications).toBe(false);
    });
});