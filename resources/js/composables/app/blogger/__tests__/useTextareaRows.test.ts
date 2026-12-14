import { useTextareaRows } from '@/composables/app/blogger/useTextareaRows';
import { beforeEach, describe, expect, it } from 'vitest';
import { effectScope } from 'vue';

describe('useTextareaRows', () => {
    beforeEach(() => {
        localStorage.clear();
    });

    it('defaults to five rows and keeps row changes local to the current editor', () => {
        const scope = effectScope();
        const state = scope.run(() => useTextareaRows())!;

        expect(state.rows.value).toBe(5);
        state.increase();

        expect(state.rows.value).toBe(6);
        expect(scope.run(() => useTextareaRows())!.rows.value).toBe(5);
        scope.stop();
    });

    it('does not restore a saved row count after initialization', () => {
        localStorage.setItem('markdown-textarea-rows:post.content', '12');

        const scope = effectScope();
        const state = scope.run(() => useTextareaRows())!;

        expect(state.rows.value).toBe(5);
        scope.stop();
    });

    it('does not exceed the row limits', () => {
        const scope = effectScope();
        const minimum = scope.run(() => useTextareaRows())!;
        const maximum = scope.run(() => useTextareaRows())!;

        for (let rows = minimum.rows.value; rows > 3; rows -= 1) {
            minimum.decrease();
        }

        for (let rows = maximum.rows.value; rows < 50; rows += 1) {
            maximum.increase();
        }

        minimum.decrease();
        maximum.increase();

        expect(minimum.rows.value).toBe(3);
        expect(minimum.canDecrease.value).toBe(false);
        expect(maximum.rows.value).toBe(50);
        expect(maximum.canIncrease.value).toBe(false);
        scope.stop();
    });
});
