import FilterSelect from '@/components/app/shared/FilterSelect.vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@/components/ui/select', async () => {
    const { defineComponent, h, inject, provide } = await vi.importActual<typeof import('vue')>('vue');
    const selectEmitKey = Symbol('select-emit');
    const passthrough = (name: string) =>
        defineComponent({
            name,
            setup: (_, { slots }) => () => h('div', slots.default?.()),
        });

    return {
        Select: defineComponent({
            name: 'SelectRoot',
            props: ['modelValue'],
            emits: ['update:modelValue'],
            setup(_, { slots, emit }) {
                provide(selectEmitKey, emit);

                return () => h('div', slots.default?.());
            },
        }),
        SelectTrigger: passthrough('SelectTrigger'),
        SelectValue: passthrough('SelectValue'),
        SelectContent: passthrough('SelectContent'),
        SelectItem: defineComponent({
            name: 'SelectItem',
            props: ['value'],
            setup(props, { slots }) {
                const emit = inject<(event: string, value: string) => void>(selectEmitKey);

                return () => h('button', { type: 'button', onClick: () => emit?.('update:modelValue', props.value) }, slots.default?.());
            },
        }),
    };
});

const options = [
    { value: 'all', label: 'All blogs' },
    { value: 7, label: 'Blogger Seven' },
];

describe('FilterSelect', () => {
    it('emits the selected option value', async () => {
        const wrapper = mount(FilterSelect, {
            props: { label: 'Blogger', options },
        });

        await wrapper.findAll('button').find((button) => button.text() === 'Blogger Seven')!.trigger('click');

        expect(wrapper.emitted('update:modelValue')).toEqual([[7]]);
    });

    it('emits undefined when the all option is selected', async () => {
        const wrapper = mount(FilterSelect, {
            props: { label: 'Blogger', options, modelValue: 7 },
        });

        await wrapper.findAll('button').find((button) => button.text() === 'All blogs')!.trigger('click');

        expect(wrapper.emitted('update:modelValue')).toEqual([[undefined]]);
    });

    it('shows the all sentinel when no value is set', () => {
        const wrapper = mount(FilterSelect, {
            props: { label: 'Blogger', options, modelValue: undefined },
        });

        expect(wrapper.findComponent({ name: 'SelectRoot' }).props('modelValue')).toBe('all');
    });

    it('shows the selected value as a string', () => {
        const wrapper = mount(FilterSelect, {
            props: { label: 'Blogger', options, modelValue: 7 },
        });

        expect(wrapper.findComponent({ name: 'SelectRoot' }).props('modelValue')).toBe('7');
    });
});
