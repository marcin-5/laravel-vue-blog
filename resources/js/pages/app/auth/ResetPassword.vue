<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { store as resetPassword } from '@/routes/password';
import type { ResetPasswordProps } from '@/types/auth.types';
import AuthFormField from '@/components/app/auth/AuthFormField.vue';

const { t } = useI18n();

const props = defineProps<ResetPasswordProps>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(resetPassword.url(), {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <AuthLayout :description="t('auth.reset_password.description')" :title="t('auth.reset_password.title')">
        <Head :title="t('auth.reset_password.title')" />

        <form @submit.prevent="submit">
            <div class="grid gap-6">
                <AuthFormField
                    id="email"
                    v-model="form.email"
                    :error="form.errors.email"
                    :label="t('auth.reset_password.email')"
                    autocomplete="email"
                    class="mt-1 block w-full"
                    name="email"
                    readonly
                    type="email"
                />

                <AuthFormField
                    id="password"
                    v-model="form.password"
                    :error="form.errors.password"
                    :label="t('auth.reset_password.password')"
                    :placeholder="t('auth.reset_password.password')"
                    autocomplete="new-password"
                    autofocus
                    class="mt-1 block w-full"
                    name="password"
                    type="password"
                />

                <AuthFormField
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    :error="form.errors.password_confirmation"
                    :label="t('auth.reset_password.password_confirmation')"
                    :placeholder="t('auth.reset_password.password_confirmation')"
                    autocomplete="new-password"
                    class="mt-1 block w-full"
                    name="password_confirmation"
                    type="password"
                />

                <Button :disabled="form.processing" class="mt-4 w-full" type="submit">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ t('auth.reset_password.submit') }}
                </Button>
            </div>
        </form>
    </AuthLayout>
</template>
