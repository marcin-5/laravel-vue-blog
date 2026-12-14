import RecentReferrers from '@/components/app/stats/RecentReferrers.vue';
import type { RecentReferrerRow } from '@/types/stats';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

const FilterSelectStub = defineComponent({
    props: ['label', 'modelValue', 'options'],
    emits: ['update:modelValue'],
    template: `
        <label>
            {{ label }}
            <select
                :aria-label="label"
                :value="modelValue"
                @change="$emit('update:modelValue', Number($event.target.value))"
            >
                <option v-for="option in options" :key="option.value" :value="option.value">
                    {{ option.label }}
                </option>
            </select>
        </label>
    `,
});

const referrers: RecentReferrerRow[] = Array.from({ length: 12 }, (_, index) => ({
    origin: `https://source-${index + 1}.example`,
    visited_at: `2025-01-02T03:${String(index).padStart(2, '0')}:05.000000Z`,
}));

function mountRecentReferrers(data: RecentReferrerRow[] = referrers, storageKeyPrefix = 'admin.stats.index') {
    return mount(RecentReferrers, {
        props: { data, storageKeyPrefix },
        global: {
            stubs: {
                FilterSelect: FilterSelectStub,
            },
        },
    });
}

describe('RecentReferrers', () => {
    beforeEach(() => {
        localStorage.clear();
    });

    it('shows five rows by default and supports selecting ten or twenty', async () => {
        const wrapper = mountRecentReferrers();
        const selector = wrapper.get('select');

        expect(selector.element.value).toBe('5');
        expect(Array.from(selector.element.options).map((option) => option.value)).toEqual(['5', '10', '20']);
        expect(wrapper.findAll('tbody tr')).toHaveLength(5);

        await selector.setValue('10');

        expect(wrapper.findAll('tbody tr')).toHaveLength(10);

        await selector.setValue('20');

        expect(wrapper.findAll('tbody tr')).toHaveLength(12);
    });

    it('persists and restores the selected row count for the stats page', async () => {
        const firstVisit = mountRecentReferrers();

        await firstVisit.get('select').setValue('10');
        firstVisit.unmount();

        const secondVisit = mountRecentReferrers();

        expect(secondVisit.get('select').element.value).toBe('10');
        expect(secondVisit.findAll('tbody tr')).toHaveLength(10);
    });

    it('does not reuse the selected row count between different stats pages', async () => {
        const adminPage = mountRecentReferrers();

        await adminPage.get('select').setValue('20');
        adminPage.unmount();

        const bloggerPage = mountRecentReferrers(referrers, 'blogger.stats.index');

        expect(bloggerPage.get('select').element.value).toBe('5');
    });

    it('shows a fallback for missing origins and formats timestamps in the local timezone', () => {
        const visitedAt = '2025-01-02T03:04:05.000000Z';
        const wrapper = mountRecentReferrers([{ origin: null, visited_at: visitedAt }]);
        const expectedTime = new Intl.DateTimeFormat(undefined, {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        }).format(new Date(visitedAt));

        expect(wrapper.text()).toContain('stats.no_referrer');
        expect(wrapper.text()).toContain(expectedTime);
    });
});
