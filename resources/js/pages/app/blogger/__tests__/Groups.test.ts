import GroupListItem from '@/components/app/blogger/GroupListItem.vue';
import GroupList from '@/components/app/blogger/GroupList.vue';
import type { AdminGroup } from '@/types/blog.types';
import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import Groups from '../Groups.vue';

// Mock dependencies
vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));
vi.mock('@inertiajs/vue3', () => ({
    useForm: vi.fn(() => ({
        processing: false,
        errors: {},
        reset: vi.fn(),
    })),
    Head: { name: 'Head', template: '<div><slot /></div>' },
    router: {
        visit: vi.fn(),
        reload: vi.fn(),
    },
    Link: { name: 'Link', props: ['href'], template: '<a :href="href"><slot /></a>' },
}));

// Mock components
vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { name: 'AppLayout', template: '<div><slot /></div>' },
}));
vi.mock('@/components/app/blogger/CreateEntitySection.vue', () => ({
    default: { template: '<div />' },
}));
vi.mock('@/components/app/blogger/GroupForm.vue', () => ({
    default: { name: 'GroupForm', template: '<div>GroupForm</div>' },
}));
vi.mock('@/components/app/blogger/GroupListItem.vue', () => ({
    default: { name: 'GroupListItem', template: '<div>GroupListItem</div>' },
}));
vi.mock('@/components/ui/button', () => ({
    Button: { name: 'Button', inheritAttrs: false, template: '<button v-bind="$attrs"><slot /></button>' },
}));

vi.mock('@/composables/app/blogger/usePostForm', () => ({
    usePostForm: () => ({
        creatingExtensionForId: { value: null },
        editingExtensionId: { value: null },
        extensionForm: { reset: vi.fn() },
        extensionEditForm: { reset: vi.fn() },
        startCreateExtension: vi.fn(),
        cancelCreateExtension: vi.fn(),
        submitCreateExtension: vi.fn(),
        startEditExtension: vi.fn(),
        cancelEditExtension: vi.fn(),
        submitEditExtension: vi.fn(),
    }),
}));

vi.mock('@/composables/app/blogger/useUIState', () => ({
    useUIState: () => ({
        expandedPostsForId: { value: null },
        togglePosts: vi.fn(),
    }),
}));

describe('Groups.vue', () => {
    const mockGroups: AdminGroup[] = [
        {
            id: 1,
            name: 'Group 1',
            slug: 'group-1',
            user_id: 1,
            content: null,
            footer: null,
            is_published: true,
            allow_registration: false,
            locale: 'en',
        },
        {
            id: 2,
            name: 'Group 2',
            slug: 'group-2',
            user_id: 1,
            content: null,
            footer: null,
            is_published: true,
            allow_registration: false,
            locale: 'en',
        },
    ];

    const defaultProps = {
        groups: mockGroups,
        canCreate: true,
    };

    it('renders the groups list', () => {
        const wrapper = mount(Groups, {
            props: defaultProps,
            global: {
                stubs: {
                    Head: true,
                },
                mocks: {
                    $t: (key: string) => key,
                },
            },
        });

        const groupItems = wrapper.findAllComponents(GroupListItem);
        expect(groupItems.length).toBe(mockGroups.length);
        expect(wrapper.findComponent(GroupList).props('groups')).toEqual(mockGroups);
        expect(wrapper.find('a').attributes('href')).toBe('/groups/content/create');
        expect(wrapper.text()).toContain('blogger.groups.create_button');
    });

    it('renders empty state when no groups are provided', () => {
        const wrapper = mount(Groups, {
            props: {
                groups: [],
                canCreate: true,
            },
            global: {
                stubs: {
                    Head: true,
                },
                mocks: {
                    $t: (key: string) => key,
                },
            },
        });

        expect(wrapper.text()).toContain('blogger.groups.empty');
        expect(wrapper.find('button').exists()).toBe(true);
    });

    it('navigates to the dedicated editor from the list empty-state action', async () => {
        const wrapper = mount(Groups, {
            props: defaultProps,
            global: {
                stubs: {
                    Head: true,
                },
                mocks: {
                    $t: (key: string) => key,
                },
            },
        });

        wrapper.findComponent(GroupList).vm.$emit('create');

        expect(router.visit).toHaveBeenCalledWith('/groups/content/create');
    });
});
