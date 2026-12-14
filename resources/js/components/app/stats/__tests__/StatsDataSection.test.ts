import StatsDataSection from '@/components/app/stats/StatsDataSection.vue';
import type { FilterState, StatsFilterConfig, StatsTableColumn } from '@/types/stats';
import { mount } from '@vue/test-utils';
import { defineComponent } from 'vue';
import { describe, expect, it, vi } from 'vitest';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

const StatsFiltersStub = defineComponent({
    name: 'StatsFilters',
    props: ['config', 'modelValue'],
    emits: ['update:modelValue'],
    render: () => null,
});

const StatsTableStub = defineComponent({
    name: 'StatsTable',
    props: ['columns', 'data', 'rowKey', 'infoKey'],
    render: () => null,
});

interface TestRow {
    row_id: number;
    name: string;
}

const columns: StatsTableColumn<TestRow>[] = [{ key: 'name', label: 'Name' }];
const data: TestRow[] = [{ row_id: 1, name: 'First' }];
const filterConfig: StatsFilterConfig = { showRangeFilter: true, blogOptions: [], sortOptions: [] };
const filterState: FilterState = {
    range: 'week',
    sort: 'views_desc',
    size: 10,
    blogger_id: undefined,
    blog_id: undefined,
    visitor_type: 'all',
    group_by: 'visitor_id',
} as FilterState;

const mountSection = (props: Record<string, unknown> = {}) =>
    mount(StatsDataSection<TestRow>, {
        props: {
            title: 'Section title',
            columns,
            data,
            rowKey: 'row_id',
            filterConfig,
            modelValue: filterState,
            ...props,
        },
        global: {
            stubs: {
                StatsFilters: StatsFiltersStub,
                StatsTable: StatsTableStub,
            },
        },
    });

describe('StatsDataSection', () => {
    it('renders the title and passes columns, data and row key to the table', () => {
        const wrapper = mountSection();

        expect(wrapper.text()).toContain('Section title');

        const table = wrapper.findComponent(StatsTableStub);
        expect(table.props('columns')).toEqual(columns);
        expect(table.props('data')).toEqual(data);
        expect(table.props('rowKey')).toBe('row_id');
    });

    it('passes the filter config and model value to StatsFilters', () => {
        const wrapper = mountSection();

        const filters = wrapper.findComponent(StatsFiltersStub);
        expect(filters.props('config')).toEqual(filterConfig);
        expect(filters.props('modelValue')).toEqual(filterState);
    });

    it('propagates filter updates to the parent v-model', () => {
        const wrapper = mountSection();

        const nextState = { ...filterState, range: 'month' };
        wrapper.findComponent(StatsFiltersStub).vm.$emit('update:modelValue', nextState);

        expect(wrapper.emitted('update:modelValue')).toEqual([[nextState]]);
    });

    it('passes the info key to the table', () => {
        const wrapper = mountSection({ infoKey: 'name' });

        expect(wrapper.findComponent(StatsTableStub).props('infoKey')).toBe('name');
    });
});
