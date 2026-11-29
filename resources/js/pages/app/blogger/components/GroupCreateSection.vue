<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const props = defineProps<{ canCreate: boolean }>();

const { t } = useI18n();
const createUrl = route('blogger.groups.content.create');
</script>

<template>
    <Button v-if="props.canCreate" as-child variant="constructive">
        <Link :href="createUrl">{{ t('blogger.groups.create_button') }}</Link>
    </Button>
</template>
