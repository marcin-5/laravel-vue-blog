<script lang="ts" setup>
import TextLink from '@/components/app/auth/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { dashboard, login, register } from '@/routes';
import { request as passwordRequest } from '@/routes/password';
import type { LoginProps } from '@/types/auth.types';
import AuthFormField from '@/components/app/auth/AuthFormField.vue';

const { t } = useI18n();

defineProps<LoginProps>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
}).withPrecognition('get', dashboard.url());

const submit = () => {
    form.post(login.url(), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthBase :description="t('auth.login.description')" :title="t('auth.login.title')">
        <Head :title="t('auth.login.title')" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form class="flex flex-col gap-6" @submit.prevent="submit">
            <div class="grid gap-6">
                <AuthFormField
                    id="email"
                    v-model="form.email"
                    :error="form.errors.email"
                    :label="t('auth.login.email')"
                    :tabindex="1"
                    autocomplete="email"
                    autofocus
                    name="email"
                    placeholder="email@example.com"
                    required
                    type="email"
                />

                <AuthFormField
                    id="password"
                    v-model="form.password"
                    :error="form.errors.password"
                    :label="t('auth.login.password')"
                    :placeholder="t('auth.login.password')"
                    :tabindex="2"
                    autocomplete="current-password"
                    name="password"
                    required
                    type="password"
                >
                    <template #labelAction>
                        <TextLink v-if="canResetPassword" :href="passwordRequest.url()" :tabindex="5" class="text-sm">
                            {{ t('auth.login.forgot_password') }}
                        </TextLink>
                    </template>
                </AuthFormField>

                <div class="flex items-center justify-between">
                    <Label class="flex items-center space-x-3" for="remember">
                        <Checkbox id="remember" v-model="form.remember" :tabindex="3" />
                        <span>{{ t('auth.login.remember') }}</span>
                    </Label>
                </div>

                <Button :disabled="form.processing" :tabindex="4" class="mt-4 w-full" type="submit">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ t('auth.login.submit') }}
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                {{ t('auth.login.no_account') }}
                <TextLink :href="register.url()" :tabindex="5">{{ t('auth.login.signup') }}</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
