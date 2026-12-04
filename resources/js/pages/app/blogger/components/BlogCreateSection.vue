<script lang="ts" setup>
import CreateSection from '@/components/blogger/CreateSection.vue';
import { create as createBlogRoute } from '@/routes/blogs';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    canCreate: boolean;
}>();
const { t } = useI18n();

function handleCreateStateChange(showCreate: boolean): void {
    if (showCreate) {
        router.visit(createBlogRoute.url());
    }
}
</script>

<template>
    <CreateSection
        :can-create="props.canCreate"
        :show-create="false"
        :title="t('blogger.create_section.title')"
        :tooltip-close="t('blogger.create_section.close_button')"
        :tooltip-create="t('blogger.create_section.create_button')"
        :tooltip-limit="t('blogger.create_section.quota_reached_tooltip')"
        @update:show-create="handleCreateStateChange"
    />
</template>
