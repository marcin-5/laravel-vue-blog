<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { computed, onMounted, ref, watch } from 'vue';
import { options as tagOptionsRoute } from '@/routes/blogger/tags';

interface Props {
    blogId: number;
    idPrefix?: string;
    modelValue?: string[]; // selected tag slugs
}

const props = withDefaults(defineProps<Props>(), {
    idPrefix: 'post-tags',
    modelValue: () => [],
});

const emit = defineEmits<{ (e: 'update:modelValue', v: string[]): void }>();

const available = ref<Array<{ id: number; name: string; slug: string }>>([]);
const selected = ref<string[]>([]);

watch(
    () => props.modelValue,
    (v) => {
        selected.value = [...(v || [])];
    },
    { immediate: true },
);

function toggle(slug: string) {
    const idx = selected.value.indexOf(slug);
    if (idx === -1) {
        selected.value.push(slug);
    } else {
        selected.value.splice(idx, 1);
    }
    emit('update:modelValue', [...selected.value]);
}

const fieldId = computed(() => `${props.idPrefix}-selector`);

async function loadTags() {
    const res = await fetch(tagOptionsRoute.url({ blog: props.blogId }), {
        headers: { Accept: 'application/json' },
    });
    available.value = await res.json();
}

onMounted(loadTags);
</script>

<template>
    <div class="space-y-4 rounded-lg border p-4">
        <label :for="fieldId" class="mb-2 block text-sm font-medium">{{ $t('blogger.post_form.tags_label') }}</label>
        <div :id="fieldId" class="flex flex-wrap gap-2">
            <Button
                v-for="tag in available"
                :key="tag.id"
                class="h-auto rounded px-2 py-1 text-sm"
                type="button"
                :variant="selected.includes(tag.slug) ? 'constructive' : 'muted'"
                @click="toggle(tag.slug)"
            >
                {{ tag.name }}
            </Button>
        </div>
        <div v-if="available" class="mt-1 text-sm text-muted-foreground">{{ $t('blogger.post_form.tags_hint') }}</div>
    </div>
</template>
