<script lang="ts" setup>
import { Checkbox } from '@/components/ui/checkbox';
import type { Category } from '@/types/blog.types';
import { localizedName } from '@/utils/localization';

interface Props {
    categories: Category[];
    selectedCategories: number[];
    idPrefix?: string;
}

interface Emits {
    (e: 'update:selectedCategories', value: number[]): void;
}

const props = withDefaults(defineProps<Props>(), {
    idPrefix: 'category',
});

const emit = defineEmits<Emits>();

function updateCategories(categoryIds: number[]) {
    emit('update:selectedCategories', categoryIds);
}

function updateCategorySelection(categoryId: number, isChecked: boolean) {
    const newSelection = isChecked
        ? [...props.selectedCategories, categoryId]
        : props.selectedCategories.filter((id) => id !== categoryId);

    updateCategories(newSelection);
}
</script>

<template>
    <div class="rounded-md border border-sidebar-border/70 p-4">
        <div class="mb-1 block text-sm font-medium">Categories</div>
        <div class="flex flex-wrap gap-3">
            <label v-for="category in props.categories" :key="`${props.idPrefix}-${category.id}`" class="inline-flex items-center gap-2">
                <Checkbox
                    :model-value="props.selectedCategories.includes(category.id)"
                    @update:model-value="(checked) => updateCategorySelection(category.id, checked === true)"
                />
                <span class="text-sm">{{ localizedName(category.name) }}</span>
            </label>
        </div>
    </div>
</template>
