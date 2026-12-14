<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { ArrowLeft } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const navigateBack = () => {
    window.history.back();
};
</script>

<template>
    <div class="flex items-center">
        <Button
            class="inline-flex items-center rounded-sm border border-border bg-card px-3 py-2 text-sm text-primary transition-colors hover:bg-secondary"
            type="button"
            variant="outline"
            @click="navigateBack"
        >
            <ArrowLeft class="mr-2 size-4" />
            <span>{{ t('blog.post_nav.back') }}</span>
        </Button>
    </div>
</template>
