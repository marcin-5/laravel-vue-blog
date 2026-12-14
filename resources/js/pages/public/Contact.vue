<script lang="ts" setup>
import ContactForm from '@/components/public/contact/ContactForm.vue';
import PublicHomeLayout from '@/layouts/PublicHomeLayout.vue';
import { submit as submitContact } from '@/routes/public/contact';
import { useI18n } from 'vue-i18n';

defineProps<{
    recipientName?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <PublicHomeLayout maxWidth="max-w-[768px]">
        <h1 class="mb-6 font-serif text-3xl font-semibold text-foreground">
            {{ t('contact.heading', 'Contact') }}
        </h1>
        <ContactForm :recipientName="recipientName" :submitRoute="submitContact.url()" />
    </PublicHomeLayout>
</template>
