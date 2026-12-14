<script lang="ts" setup>
import FormCheckboxField from '@/components/app/blogger/FormCheckboxField.vue';
import FormNumberField from '@/components/app/blogger/FormNumberField.vue';
import FormSelectField from '@/components/app/blogger/FormSelectField.vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface PublishingSettings {
    is_published: boolean;
    allow_multiple_tag_filtering?: boolean;
    locale: string;
    sidebar: number;
    page_size: number;
}

interface Props {
    errors: Record<string, string>;
    idPrefix: string;
    additionalInfo?: string;
}

defineProps<Props>();
const modelValue = defineModel<PublishingSettings>({ required: true });

const { t } = useI18n();

const translations = computed(() => ({
    published: t('blogger.form.published_label'),
    allowMultipleTagFiltering: t('blogger.form.allow_multiple_tag_filtering_label'),
    locale: t('blogger.form.locale_label'),
    sidebar: t('blogger.form.sidebar_label'),
    sidebarHint: t('blogger.form.sidebar_hint'),
    pageSize: t('blogger.form.page_size_label'),
}));

const localeOptions = [
    { value: 'en', label: 'EN' },
    { value: 'pl', label: 'PL' },
];

</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <FormCheckboxField
                :id="`${idPrefix}-published`"
                v-model="modelValue.is_published"
                :additional-info="additionalInfo"
                :error="errors.is_published"
                :label="translations.published"
            />
            <FormCheckboxField
                v-if="modelValue.allow_multiple_tag_filtering !== undefined"
                :id="`${idPrefix}-allow-multiple-tag-filtering`"
                v-model="modelValue.allow_multiple_tag_filtering"
                :error="errors.allow_multiple_tag_filtering"
                :label="translations.allowMultipleTagFiltering"
            />
            <div class="ml-auto">
                <FormSelectField
                    :id="`${idPrefix}-locale`"
                    v-model="modelValue.locale"
                    :error="errors.locale"
                    :label="translations.locale"
                    :options="localeOptions"
                />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormNumberField
                :id="`${idPrefix}-sidebar`"
                v-model="modelValue.sidebar"
                :error="errors.sidebar"
                :hint="translations.sidebarHint"
                :label="translations.sidebar"
                :max="50"
                :min="-50"
            />
            <FormNumberField
                :id="`${idPrefix}-page_size`"
                v-model="modelValue.page_size"
                :error="errors.page_size"
                :label="translations.pageSize"
                :max="100"
                :min="1"
            />
        </div>
    </div>
</template>
