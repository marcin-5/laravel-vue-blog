<script lang="ts" setup>
import TextLink from '@/components/app/auth/TextLink.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { email as sendResetEmail } from '@/routes/password';
import { login } from '@/routes';
import AuthFormField from '@/components/app/auth/AuthFormField.vue';

const { t } = useI18n();

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(sendResetEmail.url());
};
</script>

<template>
    <AuthLayout :description="t('auth.forgot_password.description')" :title="t('auth.forgot_password.title')">
        <Head :title="t('auth.forgot_password.title')" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <div class="space-y-6">
            <form @submit.prevent="submit">
                <AuthFormField
                    id="email"
                    v-model="form.email"
                    :error="form.errors.email"
                    :label="t('auth.forgot_password.email')"
                    autocomplete="email"
                    autofocus
                    name="email"
                    placeholder="email@example.com"
                    type="email"
                />

                <div class="my-6 flex items-center justify-start">
                    <Button :disabled="form.processing" class="w-full">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ t('auth.forgot_password.submit') }}
                    </Button>
                </div>
            </form>

            <div class="space-x-1 text-center text-sm text-muted-foreground">
                <TextLink :href="login.url()">{{ t('auth.forgot_password.login_link') }}</TextLink>
            </div>
        </div>
    </AuthLayout>
</template>
