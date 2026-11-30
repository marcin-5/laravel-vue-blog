import { computed, ref } from 'vue';

const DEFAULT_ROWS = 5;
const MIN_ROWS = 3;
const MAX_ROWS = 50;
export function useTextareaRows() {
    const rows = ref(DEFAULT_ROWS);

    const canDecrease = computed(() => rows.value > MIN_ROWS);
    const canIncrease = computed(() => rows.value < MAX_ROWS);

    function decrease() {
        if (canDecrease.value) {
            rows.value -= 1;
        }
    }

    function increase() {
        if (canIncrease.value) {
            rows.value += 1;
        }
    }

    return { rows, canDecrease, canIncrease, decrease, increase };
}
