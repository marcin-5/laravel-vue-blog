<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

import { useI18n } from 'vue-i18n';
import { confirm } from '@/routes/password';
import AuthFormField from '@/components/app/auth/AuthFormField.vue';

const { t } = useI18n();

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(confirm.url(), {
        onFinish: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <AuthLayout :description="t('auth.confirm_password.description')" :title="t('auth.confirm_password.title')">
        <Head :title="t('auth.confirm_password.title')" />

        <form @submit.prevent="submit">
            <div class="space-y-6">
                <AuthFormField
                    id="password"
                    v-model="form.password"
                    :error="form.errors.password"
                    :label="t('auth.confirm_password.password')"
                    autocomplete="current-password"
                    autofocus
                    class="mt-1 block w-full"
                    name="password"
                    required
                    type="password"
                />

                <div class="flex items-center">
                    <Button :disabled="form.processing" class="w-full">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ t('auth.confirm_password.submit') }}
                    </Button>
                </div>
            </div>
        </form>
    </AuthLayout>
</template>
