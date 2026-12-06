<script lang="ts" setup>
import { Button } from '@/components/ui/button/index';
import { Input } from '@/components/ui/input/index';
import { Label } from '@/components/ui/label/index';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover/index';
import { Textarea } from '@/components/ui/textarea/index';
import type { ExternalLinkItem } from '@/types/blog.types';
import { Link } from '@inertiajs/vue3';
import { Check, Info, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

interface Props {
    items: ExternalLinkItem[];
    idPrefix: string;
    errors?: Record<string, string>;
    translations: {
        label: string;
        addItem: string;
        updateItem: string;
        title: string;
        url: string;
        description: string;
        reason: string;
    };
}

interface Emits {
    (e: 'add-item', item: { title: string; url: string; description: string; reason: string }): void;
    (e: 'update-item', index: number, item: { title: string; url: string; description: string; reason: string }): void;
    (e: 'remove', index: number): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const newTitle = ref('');
const newUrl = ref('');
const newDescription = ref('');
const newReason = ref('');
const editingIndex = ref<number | null>(null);

const itemKeys = computed(() => {
    const occurrences = new Map<string, number>();

    return props.items.map((item) => {
        const base = item.id !== undefined ? `id-${item.id}` : `new-${item.title}-${item.url}`;
        const occurrence = (occurrences.get(base) ?? 0) + 1;
        occurrences.set(base, occurrence);

        return `${base}-${occurrence}`;
    });
});

const isSubmitDisabled = computed(() => {
    if (!newTitle.value || !newUrl.value) {
        return true;
    }

    return newDescription.value && !newReason.value;
});

const handleAddItem = () => {
    if (!isSubmitDisabled.value) {
        let url = newUrl.value.trim();

        if (url && !/^[a-z][a-z0-9+.-]*:\/\//i.test(url)) {
            url = `https://${url}`;
        }

        const item = {
            title: newTitle.value,
            url: url,
            description: newDescription.value,
            reason: newReason.value,
        };

        if (editingIndex.value !== null) {
            emit('update-item', editingIndex.value, item);
        } else {
            emit('add-item', item);
        }

        newTitle.value = '';
        newUrl.value = '';
        newDescription.value = '';
        newReason.value = '';
        editingIndex.value = null;
    }
};

const editItem = (index: number) => {
    const item = props.items[index];
    newTitle.value = item.title;
    newUrl.value = item.url;
    newDescription.value = item.description || '';
    newReason.value = item.reason || '';
    editingIndex.value = index;
};

const cancelEdit = () => {
    newTitle.value = '';
    newUrl.value = '';
    newDescription.value = '';
    newReason.value = '';
    editingIndex.value = null;
};
</script>

<template>
    <div class="space-y-4 rounded-lg border p-4">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-medium">{{ translations.label }}</h3>
        </div>

        <!-- Add new external link form -->
        <div class="space-y-4 pb-4">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="space-y-2">
                    <Label :for="`${idPrefix}-new-title`">{{ translations.title }}</Label>
                    <Input :id="`${idPrefix}-new-title`" v-model="newTitle" />
                </div>
                <div class="space-y-2">
                    <Label :for="`${idPrefix}-new-url`">{{ translations.url }}</Label>
                    <Input :id="`${idPrefix}-new-url`" v-model="newUrl" />
                </div>
            </div>
            <div class="space-y-2">
                <Label :for="`${idPrefix}-new-reason`">{{ translations.reason }}</Label>
                <Input :id="`${idPrefix}-new-reason`" v-model="newReason" />
            </div>
            <div class="flex flex-col items-end gap-4 lg:flex-row">
                <div class="w-full flex-1 space-y-2">
                    <Label :for="`${idPrefix}-new-desc`">{{ translations.description }}</Label>
                    <Textarea :id="`${idPrefix}-new-desc`" v-model="newDescription" rows="3" />
                    <p v-if="newDescription && !newReason" class="text-xs text-destructive">Powód jest wymagany, gdy podano opis.</p>
                </div>
                <div class="flex flex-col items-end gap-2 lg:flex-row lg:gap-4">
                    <Button :disabled="isSubmitDisabled" class="w-full justify-end lg:w-auto" type="button" variant="outline" @click="handleAddItem">
                        <component :is="editingIndex !== null ? Check : Plus" class="mr-2 h-4 w-4" />
                        {{ editingIndex !== null ? translations.updateItem : translations.addItem }}
                    </Button>
                    <Button v-if="editingIndex !== null" class="w-full justify-end lg:w-auto" type="button" variant="ghost" @click="cancelEdit">
                        Anuluj
                    </Button>
                </div>
            </div>
        </div>

        <!-- List of added links -->
        <div v-if="errors" class="space-y-1">
            <p v-for="(error, key) in errors" :key="key" class="text-xs text-destructive">
                {{ error }}
            </p>
        </div>

        <div
            v-for="(el, index) in items"
            :key="itemKeys[index]"
            class="flex items-start justify-between border-t py-2 first:border-t-0 first:pt-0 last:pb-0"
        >
            <div class="flex-1 space-y-1">
                <div class="text-sm font-medium">
                    <Link :href="el.url" class="text-primary hover:text-primary-foreground" target="_blank">{{ el.title }}</Link>
                </div>
                <div v-if="el.reason" class="flex items-center gap-1.5 text-xs text-muted-foreground/80 italic">
                    {{ el.reason }}
                    <Popover v-if="el.description">
                        <PopoverTrigger as-child>
                            <Button
                                class="inline-flex items-center justify-center rounded-full hover:text-foreground focus:outline-none"
                                type="button"
                                variant="ghost"
                            >
                                <Info class="h-3.5 w-3.5" />
                                <span class="sr-only">Opis</span>
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent class="w-80" side="right">
                            <div class="space-y-2">
                                <h4 class="leading-none font-medium">{{ translations.description }}</h4>
                                <p class="text-sm whitespace-pre-wrap text-muted-foreground">
                                    {{ el.description }}
                                </p>
                            </div>
                        </PopoverContent>
                    </Popover>
                </div>
            </div>
            <div class="ml-4 flex items-center gap-1">
                <Button class="h-8 w-8 text-muted-foreground hover:bg-muted" size="icon" type="button" variant="ghost" @click="editItem(index)">
                    <Pencil class="h-4 w-4" />
                </Button>
                <Button
                    class="h-8 w-8 text-destructive hover:bg-destructive/10"
                    size="icon"
                    type="button"
                    variant="ghost"
                    @click="$emit('remove', index)"
                >
                    <Trash2 class="h-4 w-4" />
                </Button>
            </div>
        </div>
    </div>
</template>
