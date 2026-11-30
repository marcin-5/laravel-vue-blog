import AddGroupMemberForm from '@/pages/app/blogger/components/AddGroupMemberForm.vue';
import GroupMembersFilters from '@/pages/app/blogger/components/GroupMembersFilters.vue';
import GroupMembersPagination from '@/pages/app/blogger/components/GroupMembersPagination.vue';
import GroupMembersTable from '@/pages/app/blogger/components/GroupMembersTable.vue';
import type { GroupMember } from '@/types/group-members.types';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, nextTick, shallowRef } from 'vue';
import GroupMembers from '../GroupMembers.vue';

const mocks = vi.hoisted(() => ({
    useGroupMembers: vi.fn(),
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

vi.mock('@/composables/useGroupMembers', () => ({
    useGroupMembers: mocks.useGroupMembers,
}));


const Select = defineComponent({
    name: 'SelectStub',
    props: { modelValue: { type: [String, Number], default: null } },
    emits: ['update:modelValue'],
    template: '<select :value="modelValue ?? \'\'" @change="$emit(\'update:modelValue\', $event.target.value)"><slot /></select>',
});

const member: GroupMember = {
    id: 12,
    name: 'Jane Doe',
    email: 'jane@example.com',
    group_id: 4,
    role: 'member',
    joined_at: '2026-08-10',
};

const defaultProps = {
    filters: { group_id: null, per_page: 10 as const, sort_by: 'email' as const, sort_dir: 'asc' as const, owner_id: 7 },
    groups: [{ id: 4, name: 'Tech' }],
    isAdmin: true,
    members: [member],
    owners: [{ id: 7, name: 'Jane Doe', email: 'jane@example.com' }],
    pagination: undefined,
    errors: {},
};

function setComposableState() {
    const state = {
        groupId: shallowRef('all'),
        ownerId: shallowRef(null),
        perPage: shallowRef('10'),
        sortBy: shallowRef('email'),
        sortDir: shallowRef('asc'),
        isAdding: shallowRef(false),
        isMutating: shallowRef(false),
        changeGroup: vi.fn(),
        changeOwner: vi.fn(),
        changePerPage: vi.fn(),
        changeRole: vi.fn(),
        changeSortBy: vi.fn(),
        changeSortDir: vi.fn(),
        addMember: vi.fn(),
        removeMember: vi.fn(),
        visitPage: vi.fn(),
    };

    mocks.useGroupMembers.mockReturnValue(state);

    return state;
}

function mountPage(props = defaultProps) {
    const state = setComposableState();

    return {
        state,
        wrapper: mount(GroupMembers, {
            props,
            global: {
                stubs: {
                    AppLayout: {
                        name: 'AppLayout',
                        props: ['breadcrumbs'],
                        template: '<div><a v-for="item in breadcrumbs" :key="item.href" :href="item.href">{{ item.title }}</a><slot /></div>',
                    },
                    Button: { template: '<button v-bind="$attrs"><slot /></button>' },
                    Select,
                    SelectContent: { template: '<slot />' },
                    SelectItem: { template: '<option :value="$attrs.value"><slot /></option>' },
                    SelectTrigger: { template: '<span><slot /></span>' },
                    SelectValue: { template: '<span />' },
                },
            },
        }),
    };
}

describe('GroupMembers.vue', () => {
    it('composes filters, add form, table, and pagination with page props', () => {
        const { wrapper } = mountPage();

        expect(wrapper.findComponent(GroupMembersFilters).props()).toMatchObject({
            groups: defaultProps.groups,
            isAdmin: true,
            owners: defaultProps.owners,
        });
        expect(wrapper.findComponent(AddGroupMemberForm).props('groupId')).toBe('all');
        expect(wrapper.findComponent(GroupMembersTable).props('members')).toEqual(defaultProps.members);
        expect(wrapper.findComponent(GroupMembersPagination).props('pagination')).toBeUndefined();
        expect(wrapper.findAll('a').map((link) => link.attributes('href'))).toContain('/dashboard');
    });

    it('shows the owner selector for administrators and an empty state for empty lists', () => {
        const { wrapper: adminWrapper } = mountPage();
        expect(adminWrapper.text()).toContain('list.owner');

        const { wrapper: bloggerWrapper } = mountPage({ ...defaultProps, isAdmin: false, members: [], owners: [] });
        expect(bloggerWrapper.text()).not.toContain('list.owner');
        expect(bloggerWrapper.text()).toContain('list.no_results');
    });

    it('shows a success status after adding a member', async () => {
        const { state, wrapper } = mountPage();
        const resetEmail = vi.fn();

        wrapper.findComponent(AddGroupMemberForm).vm.$emit('submit', { email: 'new@example.com', role: 'member' }, resetEmail);

        const onSuccess = state.addMember.mock.calls[0]?.[1];
        expect(onSuccess).toEqual(expect.any(Function));

        onSuccess?.();
        await nextTick();

        expect(resetEmail).toHaveBeenCalledOnce();
        expect(wrapper.get('[role="status"]').text()).toContain('blogger.group_members.add_success');
    });
});
