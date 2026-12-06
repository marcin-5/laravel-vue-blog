import StatsTable from '@/components/stats/StatsTable.vue';
import type { StatsTableColumn } from '@/types/stats';
import { formatDateTime } from '@/utils/dateUtils';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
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

const rows: TestRow[] = [
    { id: 1, name: 'First', last_seen_at: '2026-01-01 10:00:00', hidden_value: 'secret' },
];

const columns: StatsTableColumn<TestRow>[] = [
    { key: 'name', label: 'Name' },
    { key: 'last_seen_at', label: 'Last seen', isDate: true },
    { key: 'name', label: 'Upper', format: (row) => row.name.toUpperCase() },
    { key: 'hidden_value', label: 'Hidden', visible: false },
];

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
});
