<script lang="ts" setup>
import CategorySelector from '@/components/app/blogger/CategorySelector.vue';
import BlogContentFields from '@/components/app/blogger/BlogContentFields.vue';
import BlogSeoFields from '@/components/app/blogger/BlogSeoFields.vue';
import FormPublishingSettings from '@/components/app/blogger/FormPublishingSettings.vue';
import FormSubmitActions from '@/components/app/blogger/FormSubmitActions.vue';
import { useBlogFormLogic } from '@/composables/app/blogger/useBlogFormLogic';
import { useBloggerFormTranslations } from '@/composables/app/blogger/useBloggerFormTranslations';
import type { EditableBlog as Blog, BlogContentTranslations, BlogFormData, Category } from '@/types/blog.types';
import { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const { actionTranslations, createMarkdownTranslations } = useBloggerFormTranslations();

interface Props {
    blog?: Blog;
    categories: Category[];
    isEdit?: boolean;
    idPrefix?: string;
    form?: InertiaForm<BlogFormData>;
}

interface Emits {
    submit: [form: InertiaForm<BlogFormData>];
    apply: [form: InertiaForm<BlogFormData>];
    cancel: [];
}

const props = withDefaults(defineProps<Props>(), {
    isEdit: false,
    idPrefix: 'blog',
});

const emit = defineEmits<Emits>();

const { form, fieldIdPrefix, updateCategories } = useBlogFormLogic({
    blog: props.blog,
    isEdit: props.isEdit,
    externalForm: props.form,
});

const seoTranslations = computed(() => ({
    name: t('blogger.form.name_label'),
    namePlaceholder: props.isEdit ? '' : t('blogger.form.name_placeholder'),
    seoTitle: t('blogger.form.seo_title_label'),
    seoTitlePlaceholder: t('blogger.form.seo_title_placeholder'),
    seoDescription: t('blogger.form.seo_description_label'),
    seoDescriptionPlaceholder: t('blogger.form.seo_description_placeholder'),
    aboutSeoDescription: t('blogger.form.about_seo_description_label'),
    aboutSeoDescriptionPlaceholder: t('blogger.form.about_seo_description_placeholder'),
    contactSeoDescription: t('blogger.form.contact_seo_description_label'),
    contactSeoDescriptionPlaceholder: t('blogger.form.contact_seo_description_placeholder'),
    motto: t('blogger.form.motto_label'),
    mottoPlaceholder: props.isEdit ? '' : t('blogger.form.motto_placeholder'),
    mottoTooltip: t('blogger.form.motto_tooltip'),
    characters: t('blogger.post_form.characters'),
}));

const markdownTranslations = createMarkdownTranslations();

const contentTranslations = computed<BlogContentTranslations>(() => ({
    description: {
        label: t('blogger.form.description_label'),
        placeholder: props.isEdit ? '' : t('blogger.form.description_placeholder'),
        markdown: markdownTranslations.value,
    },
    landingContent: {
        label: t('blogger.form.landing_content_label'),
        placeholder: props.isEdit ? '' : t('blogger.form.landing_content_placeholder'),
        markdown: markdownTranslations.value,
    },
    about: {
        label: t('blogger.form.about_label'),
        placeholder: props.isEdit ? '' : t('blogger.form.about_placeholder'),
        markdown: markdownTranslations.value,
    },
    footer: {
        label: t('blogger.form.footer_label'),
        placeholder: props.isEdit ? '' : t('blogger.form.footer_placeholder'),
        markdown: markdownTranslations.value,
    },
}));

function handleSubmit() {
    emit('submit', form);
}

function handleApply() {
    emit('apply', form);
}

function handleCancel() {
    emit('cancel');
}
</script>

<template>
    <div class="rounded-md border border-sidebar-border/70 p-4">
        <form class="space-y-4" @submit.prevent="handleSubmit">
            <BlogSeoFields
                :field-id-prefix="fieldIdPrefix"
                :form="form"
                :translations="seoTranslations"
                @update:name="form.name = $event"
                @update:seo-title="form.seo_title = $event"
                @update:seo-description="form.seo_description = $event"
                @update:about-seo-description="form.about_seo_description = $event"
                @update:contact-seo-description="form.contact_seo_description = $event"
                @update:motto="form.motto = $event"
            />

            <BlogContentFields
                :field-id-prefix="fieldIdPrefix"
                :form="form"
                :is-edit="props.isEdit"
                :translations="contentTranslations"
                @cancel="handleCancel"
                @update:description="form.description = $event"
                @update:landing-content="form.landing_content = $event"
                @update:about="form.about = $event"
                @update:footer="form.footer = $event"
            />

            <FormPublishingSettings
                v-model="form"
                :additional-info="props.isEdit && props.blog ? `/${props.blog.slug}` : undefined"
                :errors="form.errors"
                :id-prefix="fieldIdPrefix"
            />

            <CategorySelector
                :categories="props.categories"
                :id-prefix="`${fieldIdPrefix}-cat`"
                :selected-categories="form.categories"
                @update:selected-categories="updateCategories"
            />
            <div v-if="form.errors.categories" class="mt-1 text-sm font-semibold text-error">
                {{ form.errors.categories }}
            </div>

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
