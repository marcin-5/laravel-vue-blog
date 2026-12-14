<script lang="ts" setup>
import FormCheckboxField from '@/components/app/blogger/FormCheckboxField.vue';
import FormNumberField from '@/components/app/blogger/FormNumberField.vue';
import PostFormField from '@/components/app/blogger/PostFormField.vue';
import { useSeoLengthClasses } from '@/composables/app/blogger/useSeoLengthClasses';
import type { PostFormData } from '@/types/blog.types';
import type { InertiaForm } from '@inertiajs/vue3';

interface PostCoreTranslations {
    published: string;
    unlisted: string;
    extension: string;
    allowComments: string;
    commentsMaxDepth: string;
    commentsMaxDepthHint: string;
    title: string;
    titlePlaceholder: string;
    seoTitle: string;
    seoTitlePlaceholder: string;
    excerpt: string;
    excerptPlaceholder: string;
    characters: string;
}

interface Props {
    idPrefix: string;
    groupId?: number;
    translations: PostCoreTranslations;
}

const props = defineProps<Props>();
const form = defineModel<InertiaForm<PostFormData>>('form', { required: true });
const isUnlisted = defineModel<boolean>('unlisted', { required: true });
const isExtension = defineModel<boolean>('extension', { required: true });

const { getRangeClass, getThresholdClass } = useSeoLengthClasses();
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-4">
            <FormCheckboxField :id="`${props.idPrefix}-published`" v-model="form.is_published" :label="props.translations.published" />

            <FormCheckboxField :id="`${props.idPrefix}-unlisted`" v-model="isUnlisted" :label="props.translations.unlisted" />

            <FormCheckboxField :id="`${props.idPrefix}-extension`" v-model="isExtension" :label="props.translations.extension" />

            <FormCheckboxField
                v-if="!isExtension"
                :id="`${props.idPrefix}-allow-comments`"
                v-model="form.allow_comments"
                :label="props.translations.allowComments"
            />
        </div>

        <div v-if="!isExtension && form.allow_comments" class="max-w-xs">
            <FormNumberField
                :id="`${props.idPrefix}-comments-max-depth`"
                v-model="form.comments_max_depth"
                :error="form.errors?.comments_max_depth"
                :hint="props.translations.commentsMaxDepthHint"
                :label="props.translations.commentsMaxDepth"
                :max="100"
                :min="0"
            />
        </div>

        <PostFormField
            :id="`${props.idPrefix}-title`"
            v-model="form.title"
            :error="form.errors?.title"
            :hint="`${form.title?.length || 0} ${props.translations.characters}`"
            :input-class="getRangeClass(form.title, 50, 60)"
            :label="props.translations.title"
            :placeholder="props.translations.titlePlaceholder"
            required
            type="input"
        />

        <template v-if="!isExtension">
            <PostFormField
                v-if="!props.groupId && !form.group_id"
                :id="`${props.idPrefix}-seo-title`"
                v-model="form.seo_title"
                :error="form.errors?.seo_title"
                :hint="`${form.seo_title?.length || 0} ${props.translations.characters}`"
                :input-class="getRangeClass(form.seo_title, 50, 60)"
                :label="props.translations.seoTitle"
                :placeholder="props.translations.seoTitlePlaceholder"
                type="input"
            />

            <PostFormField
                :id="`${props.idPrefix}-excerpt`"
                v-model="form.excerpt"
                :error="form.errors?.excerpt"
                :hint="`${form.excerpt?.length || 0} ${props.translations.characters}`"
                :input-class="getThresholdClass(form.excerpt, 120, 160)"
                :label="props.translations.excerpt"
                :placeholder="props.translations.excerptPlaceholder"
                :rows="2"
                type="textarea"
            />
        </template>
    </div>
</template>
