import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import ThemeManagementForm from '../ThemeManagementForm.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick } from 'vue';

const routerMocks = vi.hoisted(() => ({
    get: vi.fn(),
    replace: vi.fn(),
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');

    return {
        router: routerMocks,
        useForm: vi.fn((data) =>
            Object.assign(reactive(data), {
                processing: false,
                errors: {},
                patch: vi.fn(),
                clearErrors: vi.fn(),
            }),
        ),
    };
});

vi.mock('@/components/app/blogger/FormSelectField.vue', () => ({
    default: {
        name: 'FormSelectField',
        props: ['modelValue', 'options'],
        emits: ['update:modelValue'],
        template: `<div><button v-for="option in options" :key="option.value" type="button" @click="$emit('update:modelValue', String(option.value))">{{ option.label }}</button></div>`,
    },
}));

vi.mock('@/components/app/blogger/EntityThemeSection.vue', () => ({
    default: {
        name: 'EntityThemeSection',
        props: ['modelValue', 'errors'],
        emits: ['update:modelValue'],
        template: `<div>
            <div data-testid="theme">{{ JSON.stringify(modelValue) }}</div>
            <div data-testid="errors">{{ JSON.stringify(errors) }}</div>
            <button type="button" data-testid="edit-light" @click="$emit('update:modelValue', { ...modelValue, light: { ...(modelValue?.light ?? {}), '--edited-light': '#000000' } })" />
        </div>`,
    },
}));

vi.mock('@/components/ui/button', () => ({
    Button: {
        template: '<button v-bind="$attrs"><slot /></button>',
    },
}));

describe('ThemeManagementForm.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        window.history.replaceState({}, '', '/blogs/theme');
    });

    it('loads the selected blog theme and saves only the selected blog', async () => {
        const firstTheme = { light: { '--background': '#ffffff' } };
        const secondTheme = { light: { '--background': '#eeeeee' } };
        const wrapper = mount(ThemeManagementForm, {
            props: {
                entityType: 'blog',
                title: 'Theme management',
                entities: [
                    { id: 1, name: 'First blog', theme: firstTheme },
                    { id: 2, name: 'Second blog', theme: secondTheme },
                ],
                selectedEntity: { id: 1, name: 'First blog', theme: firstTheme },
            },
        });

        expect(wrapper.get('[data-testid="theme"]').text()).toBe(JSON.stringify(firstTheme));

        await wrapper.findAll('button')[1].trigger('click');
        await wrapper.get('form').trigger('submit');

        expect(wrapper.get('[data-testid="theme"]').text()).toBe(JSON.stringify(secondTheme));
        expect(vi.mocked(useForm).mock.results[0].value.patch).toHaveBeenCalledWith('/blogs/2', { preserveScroll: true });
    });

    it('uses the group update route for a selected group', async () => {
        const wrapper = mount(ThemeManagementForm, {
            props: {
                entityType: 'group',
                title: 'Theme management',
                entities: [{ id: 7, name: 'Group', theme: { dark: { '--background': '#111111' } } }],
                selectedEntity: { id: 7, name: 'Group', theme: { dark: { '--background': '#111111' } } },
            },
        });

        await wrapper.get('form').trigger('submit');

        expect(vi.mocked(useForm).mock.results[0].value.patch).toHaveBeenCalledWith('/groups/content/7', {
            preserveScroll: true,
        });
    });

    it('uses the selected entity props immediately when its id is in the URL', () => {
        const selectedTheme = { dark: { '--background': '#111111' } };
        window.history.replaceState({}, '', '/blogs/theme?entity_id=2');

        const wrapper = mount(ThemeManagementForm, {
            props: {
                entityType: 'blog',
                title: 'Theme management',
                entities: [
                    { id: 1, name: 'First blog', theme: { light: { '--background': '#ffffff' } } },
                    { id: 2, name: 'Second blog', theme: selectedTheme },
                ],
                selectedEntity: { id: 2, name: 'Second blog', theme: selectedTheme },
            },
        });

        expect(wrapper.get('[data-testid="theme"]').text()).toBe(JSON.stringify(selectedTheme));
        expect(routerMocks.get).not.toHaveBeenCalled();
        expect(routerMocks.replace).not.toHaveBeenCalled();
    });

    it('replaces an invalid entity id with the server-selected fallback without requesting data', () => {
        const fallbackTheme = { light: { '--background': '#eeeeee' } };
        window.history.replaceState({}, '', '/groups/content/theme?entity_id=999');

        const wrapper = mount(ThemeManagementForm, {
            props: {
                entityType: 'group',
                title: 'Theme management',
                entities: [{ id: 7, name: 'Available group', theme: fallbackTheme }],
                selectedEntity: { id: 7, name: 'Available group', theme: fallbackTheme },
            },
        });

        expect(wrapper.get('[data-testid="theme"]').text()).toBe(JSON.stringify(fallbackTheme));
        expect(routerMocks.replace).toHaveBeenCalledWith({
            url: '/groups/content/theme?entity_id=7',
            preserveState: true,
        });
        expect(routerMocks.get).not.toHaveBeenCalled();
    });

    it('updates the selected entity URL with replace when the selector changes', async () => {
        const firstTheme = { light: { '--background': '#ffffff' } };
        const secondTheme = { dark: { '--background': '#111111' } };
        window.history.replaceState({}, '', '/blogs/theme?entity_id=1');

        const wrapper = mount(ThemeManagementForm, {
            props: {
                entityType: 'blog',
                title: 'Theme management',
                entities: [
                    { id: 1, name: 'First blog', theme: firstTheme },
                    { id: 2, name: 'Second blog', theme: secondTheme },
                ],
                selectedEntity: { id: 1, name: 'First blog', theme: firstTheme },
            },
        });

        await wrapper.findAll('button')[1].trigger('click');

        expect(wrapper.get('[data-testid="theme"]').text()).toBe(JSON.stringify(secondTheme));
        expect(routerMocks.replace).toHaveBeenCalledWith({
            url: '/blogs/theme?entity_id=2',
            preserveState: true,
        });
        expect(routerMocks.get).not.toHaveBeenCalled();
    });

    it('keeps the selected entity and dark changes when the light variant is edited', async () => {
        const selectedTheme = {
            light: { '--background': '#ffffff' },
            dark: { '--background': '#111111' },
        };
        window.history.replaceState({}, '', '/blogs/theme?entity_id=2');

        const wrapper = mount(ThemeManagementForm, {
            props: {
                entityType: 'blog',
                title: 'Theme management',
                entities: [
                    { id: 1, name: 'First blog', theme: {} },
                    { id: 2, name: 'Second blog', theme: selectedTheme },
                ],
                selectedEntity: { id: 2, name: 'Second blog', theme: selectedTheme },
            },
        });

        await wrapper.get('[data-testid="edit-light"]').trigger('click');

        expect(wrapper.findComponent({ name: 'FormSelectField' }).props('modelValue')).toBe('2');
        expect(JSON.parse(wrapper.get('[data-testid="theme"]').text())).toEqual({
            light: { '--background': '#ffffff', '--edited-light': '#000000' },
            dark: { '--background': '#111111' },
        });
        expect(routerMocks.replace).not.toHaveBeenCalled();
    });

    it('keeps the selected entity and displays validation errors while saving', async () => {
        const selectedTheme = { light: { '--background': '#ffffff' } };
        window.history.replaceState({}, '', '/groups/content/theme?entity_id=7');

        const wrapper = mount(ThemeManagementForm, {
            props: {
                entityType: 'group',
                title: 'Theme management',
                entities: [{ id: 7, name: 'Group', theme: selectedTheme }],
                selectedEntity: { id: 7, name: 'Group', theme: selectedTheme },
            },
        });
        const form = vi.mocked(useForm).mock.results[0]?.value as {
            errors: Record<string, string>;
            processing: boolean;
        };

        form.errors['theme.light.--background'] = 'Invalid color';
        form.processing = true;
        await nextTick();

        expect(wrapper.findComponent({ name: 'FormSelectField' }).props('modelValue')).toBe('7');
        expect(wrapper.get('[data-testid="errors"]').text()).toBe(JSON.stringify({ 'theme.light.--background': 'Invalid color' }));
        expect(wrapper.get('button[type="submit"]').attributes('disabled')).toBeDefined();
        expect(routerMocks.replace).not.toHaveBeenCalled();
    });
});