<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { ArrowDown, ArrowUp, Pencil, Trash2 } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

interface RecommendedLink {
    id: number;
    url: string;
    name: string | null;
    description: string | null;
    category_id: number | null;
    display_order: number;
}

interface Props {
    link: RecommendedLink;
    isFirst: boolean;
    isLast: boolean;
    isReordering: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    edit: [];
    delete: [];
    move: [direction: -1 | 1];
}>();

const { t } = useI18n();
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <a class="font-medium break-all underline" :href="props.link.url" rel="noopener noreferrer" target="_blank">
                {{ props.link.name || props.link.url }}
            </a>
            <p v-if="props.link.name" class="mt-1 text-sm break-all text-muted-foreground">{{ props.link.url }}</p>
            <p v-if="props.link.description" class="mt-2 text-sm whitespace-pre-wrap">{{ props.link.description }}</p>
        </div>
        <div class="flex items-center gap-1">
            <Button
                :aria-label="t('blogger.recommended_links.move_up')"
                :disabled="props.isReordering || props.isFirst"
                class="size-8"
                size="icon"
                type="button"
                variant="ghost"
                @click="emit('move', -1)"
            >
                <ArrowUp class="size-4" />
            </Button>
            <Button
                :aria-label="t('blogger.recommended_links.move_down')"
                :disabled="props.isReordering || props.isLast"
                class="size-8"
                size="icon"
                type="button"
                variant="ghost"
                @click="emit('move', 1)"
            >
                <ArrowDown class="size-4" />
            </Button>
            <Button :aria-label="t('blogger.recommended_links.edit')" class="size-8" size="icon" type="button" variant="ghost" @click="emit('edit')">
                <Pencil class="size-4" />
            </Button>
            <Button
                :aria-label="t('blogger.recommended_links.delete')"
                class="size-8 text-destructive hover:bg-destructive/10"
                size="icon"
                type="button"
                variant="ghost"
                @click="emit('delete')"
            >
                <Trash2 class="size-4" />
            </Button>
        </div>
    </div>
</template>
