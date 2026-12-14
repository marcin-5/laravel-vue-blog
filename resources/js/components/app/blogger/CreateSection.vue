<script lang="ts" setup>
import { TooltipButton } from '@/components/ui/tooltip';
import { Plus, X } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

interface Props {
    title: string;
    canCreate: boolean;
    tooltipCreate: string;
    tooltipLimit: string;
    tooltipClose?: string;
}

const props = defineProps<Props>();
const showCreate = defineModel<boolean>('showCreate', { required: true });

const toggleVariant = computed<'muted' | 'exit' | 'constructive'>(() => {
    if (!props.canCreate) {
        return 'muted';
    }

    return showCreate.value ? 'exit' : 'constructive';
});
</script>

<template>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">{{ title }}</h1>
            <TooltipButton
                :disabled="!canCreate"
                :variant="toggleVariant"
                size="icon"
                tooltip-content=""
                @click="showCreate = !showCreate"
            >
                <X v-if="showCreate" />
                <Plus v-else />
                <template #tooltip>
                    <template v-if="!canCreate">
                        {{ tooltipLimit }}
                    </template>
                    <template v-else>
                        {{ showCreate ? tooltipClose || t('blogger.actions.close') : tooltipCreate }}
                    </template>
                </template>
            </TooltipButton>
        </div>

        <div v-if="showCreate">
            <slot name="form" />
        </div>
    </div>
</template>
