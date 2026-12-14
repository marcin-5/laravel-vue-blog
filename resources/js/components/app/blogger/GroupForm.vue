<script lang="ts" setup>
import EntityMarkdownField from '@/components/app/blogger/EntityMarkdownField.vue';
import FormCheckboxField from '@/components/app/blogger/FormCheckboxField.vue';
import FormPublishingSettings from '@/components/app/blogger/FormPublishingSettings.vue';
import FormSubmitActions from '@/components/app/blogger/FormSubmitActions.vue';
import PostFormField from '@/components/app/blogger/PostFormField.vue';
import { useBloggerFormTranslations } from '@/composables/app/blogger/useBloggerFormTranslations';
import type { AdminGroup as Group, GroupFormData } from '@/types/blog.types';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const { actionTranslations, createMarkdownTranslations } = useBloggerFormTranslations();

interface Props {
    group?: Pick<Group, 'id'>;
    isEdit?: boolean;
    idPrefix?: string;
    form: InertiaForm<GroupFormData>;
}

interface Emits {
    submit: [];
    apply: [];
    cancel: [];
}

const props = withDefaults(defineProps<Props>(), {
    isEdit: false,
    idPrefix: 'new',
});

const emit = defineEmits<Emits>();

const form = props.form;
const fieldIdPrefix = computed(() => `${props.isEdit ? 'edit' : 'create'}-group-${props.group?.id ?? props.idPrefix}`);

const baseTranslations = computed(() => ({
    name: t('blogger.group_form.name_label'),
    namePlaceholder: props.isEdit ? '' : t('blogger.group_form.name_placeholder'),
    content: t('blogger.group_form.content_label'),
    contentPlaceholder: props.isEdit ? '' : t('blogger.group_form.content_placeholder'),
    footer: t('blogger.group_form.footer_label'),
    footerPlaceholder: props.isEdit ? '' : t('blogger.group_form.footer_placeholder'),
    allowRegistration: t('blogger.group_form.allow_registration_label'),
}));

const contentTranslations = createMarkdownTranslations();
const footerTranslations = createMarkdownTranslations();

function handleSubmit() {
    emit('submit');
}

function handleApply() {
    emit('apply');
}

function handleCancel() {
    emit('cancel');
}
</script>

<template>
    <div class="rounded-md border border-sidebar-border/70 p-4">
        <form class="space-y-4" @submit.prevent="handleSubmit">
            <PostFormField
                :id="`${fieldIdPrefix}-name`"
                v-model="form.name"
                :error="form.errors.name"
                :label="baseTranslations.name"
                :placeholder="baseTranslations.namePlaceholder"
                required
                type="input"
            />

            <EntityMarkdownField
                :id="`${fieldIdPrefix}-content`"
                storage-key="group.content"
                v-model="form.content"
                :error="form.errors.content"
                :is-edit="props.isEdit"
                :is-processing="form.processing"
                :label="baseTranslations.content"
                :placeholder="baseTranslations.contentPlaceholder"
                :translations="contentTranslations"
                @cancel="handleCancel"
            />

            <EntityMarkdownField
                :id="`${fieldIdPrefix}-footer`"
                storage-key="group.footer"
                v-model="form.footer"
                :error="form.errors.footer"
                :is-edit="props.isEdit"
                :is-processing="form.processing"
                :label="baseTranslations.footer"
                :placeholder="baseTranslations.footerPlaceholder"
                :translations="footerTranslations"
                @cancel="handleCancel"
            />

            <FormCheckboxField
                :id="`${fieldIdPrefix}-allow-registration`"
                v-model="form.allow_registration"
                :error="form.errors.allow_registration"
                :label="baseTranslations.allowRegistration"
            />

            <FormPublishingSettings v-model="form" :errors="form.errors" :id-prefix="fieldIdPrefix" />

            <FormSubmitActions
                :is-edit="props.isEdit"
                :is-processing="form.processing"
                :translations="{
                    cancel: actionTranslations.cancel,
                    create: actionTranslations.create,
                    save: actionTranslations.save,
                    apply: actionTranslations.apply,
                    creating: actionTranslations.creating,
                    saving: actionTranslations.saving,
                }"
                @apply="handleApply"
                @cancel="handleCancel"
                @submit="handleSubmit"
            />
        </form>
    </div>
</template>
