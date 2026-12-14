import StatsTable from '@/components/app/stats/StatsTable.vue';
import type { StatsTableColumn } from '@/types/stats';
import { formatDateTime } from '@/utils/dateUtils';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
        locale: { value: 'pl' },
    }),
}));

vi.mock('@/utils/dateUtils', () => ({
    formatDateTime: vi.fn((value: string | null | undefined) => `formatted:${value}`),
}));

interface TestRow {
    id: number;
    name: string;
    last_seen_at: string;
    hidden_value: string;
}

interface MetricRow {
    id: number;
    views: number | null;
    total_views: number;
}

const rows: TestRow[] = [{ id: 1, name: 'First', last_seen_at: '2026-01-01 10:00:00', hidden_value: 'secret' }];

const columns: StatsTableColumn<TestRow>[] = [
    { key: 'name', label: 'Name' },
    { key: 'last_seen_at', label: 'Last seen', isDate: true },
    { key: 'name', label: 'Upper', format: (row) => row.name.toUpperCase() },
    { key: 'hidden_value', label: 'Hidden', visible: false },
];

const metricColumns: StatsTableColumn<MetricRow>[] = [{ key: 'views', secondaryKey: 'total_views', label: 'Views' }];

describe('StatsTable', () => {
    it('formats isDate cells with formatDateTime', () => {
        const wrapper = mount(StatsTable<TestRow>, {
            props: { columns, data: rows, rowKey: 'id' },
        });

        expect(formatDateTime).toHaveBeenCalledWith('2026-01-01 10:00:00');
        expect(wrapper.text()).toContain('formatted:2026-01-01 10:00:00');
    });

    it('renders custom formatted cells with the column format function', () => {
        const wrapper = mount(StatsTable<TestRow>, {
            props: { columns, data: rows, rowKey: 'id' },
        });

        expect(wrapper.text()).toContain('FIRST');
    });

    it('hides columns with visible set to false', () => {
        const wrapper = mount(StatsTable<TestRow>, {
            props: { columns, data: rows, rowKey: 'id' },
        });

        expect(wrapper.text()).not.toContain('Hidden');
        expect(wrapper.text()).not.toContain('secret');
    });

    it('shows the empty state when there is no data', () => {
        const wrapper = mount(StatsTable<TestRow>, {
            props: { columns, data: [], rowKey: 'id' },
        });

        expect(wrapper.text()).toContain('stats.no_data');
    });

    it('renders lifetime totals and explains when period values are unavailable', () => {
        const wrapper = mount(StatsTable<MetricRow>, {
            props: {
                columns: metricColumns,
                data: [
                    { id: 1, views: 15, total_views: 234_567 },
                    { id: 2, views: null, total_views: 987_654 },
                ],
                rowKey: 'id',
            },
        });

        expect(wrapper.text()).toContain('stats.period');
        expect(wrapper.text()).toContain('15');
        expect(wrapper.text()).toMatch(/stats\.total:\s*234[\s\u00a0]567/);
        expect(wrapper.text()).toContain('stats.no_period_data');
        expect(wrapper.text()).toMatch(/stats\.total:\s*987[\s\u00a0]654/);
    });

    it('keeps paired values in a horizontally scrollable table at a 375px viewport', () => {
        const wrapper = mount(StatsTable<MetricRow>, {
            props: {
                columns: metricColumns,
                data: [{ id: 1, views: 15, total_views: 234_567 }],
                rowKey: 'id',
            },
        });
        wrapper.element.style.width = '375px';

        expect(wrapper.element.style.width).toBe('375px');
        expect(wrapper.text()).toContain('15');
        expect(wrapper.text()).toMatch(/234[\s\u00a0]567/);
        expect(wrapper.find('.overflow-x-auto').exists()).toBe(true);
        expect(wrapper.html()).toMatchSnapshot();
    });
});
