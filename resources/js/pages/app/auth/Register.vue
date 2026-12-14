<script lang="ts" setup>
import TextLink from '@/components/app/auth/TextLink.vue';
import { Button } from '@/components/ui/button';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { home, login, register } from '@/routes';
import type { RegisterProps } from '@/types/auth.types';
import AuthFormField from '@/components/app/auth/AuthFormField.vue';

const { t } = useI18n();

const props = defineProps<RegisterProps>();

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    if (!props.registrationEnabled) return;
    form.post(props.registrationAction ?? register.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head :title="t('auth.register.title')" />

    <AuthBase
        :description="props.registrationEnabled ? t('auth.register.description') : t('auth.register.unavailable_description')"
        :title="props.registrationEnabled ? t('auth.register.title') : t('auth.register.unavailable_title')"
    >
        <template v-if="props.registrationEnabled">
            <form class="flex flex-col gap-6" @submit.prevent="submit">
                <div class="grid gap-6">
                    <div v-if="props.groupName" class="text-center text-sm text-muted-foreground">
                        {{ t('auth.register.group_description', { group: props.groupName }) }}
                    </div>

                    <AuthFormField
                        id="name"
                        v-model="form.name"
                        :error="form.errors.name"
                        :label="t('auth.register.name')"
                        :placeholder="t('auth.register.name_placeholder')"
                        autocomplete="name"
                        :tabindex="1"
                        autofocus
                        name="name"
                        required
                        type="text"
                    />

                    <AuthFormField
                        id="email"
                        v-model="form.email"
                        :error="form.errors.email"
                        :label="t('auth.register.email')"
                        :placeholder="t('auth.register.email_placeholder')"
                        autocomplete="email"
                        :tabindex="2"
                        name="email"
                        required
                        type="email"
                    />

                    <AuthFormField
                        id="password"
                        v-model="form.password"
                        :error="form.errors.password"
                        :label="t('auth.register.password')"
                        :placeholder="t('auth.register.password_placeholder')"
                        autocomplete="new-password"
                        :tabindex="3"
                        name="password"
                        required
                        type="password"
                    />

                    <AuthFormField
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :error="form.errors.password_confirmation"
                        :label="t('auth.register.password_confirmation')"
                        :placeholder="t('auth.register.password_confirmation_placeholder')"
                        autocomplete="new-password"
                        :tabindex="4"
                        name="password_confirmation"
                        required
                        type="password"
                    />

                    <Button :disabled="form.processing" class="mt-2 w-full" tabindex="5" type="submit">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ t('auth.register.submit') }}
                    </Button>
                </div>

                <div class="text-center text-sm text-muted-foreground">
                    {{ t('auth.register.already_have_account') }}
                    <TextLink :href="login.url()" :tabindex="6" class="underline underline-offset-4">
                        {{ t('auth.register.login_link') }}
                    </TextLink>
                </div>
            </form>
        </template>
        <template v-else>
            <div class="flex flex-col gap-2 text-center text-sm text-muted-foreground">
                <div>
                    {{ t('auth.register.already_have_account') }}
                    <TextLink :href="login.url()" class="font-light underline underline-offset-4">
                        {{ t('auth.register.login_link') }}
                    </TextLink>
                </div>
                <TextLink :href="home.url()" class="mt-4 underline underline-offset-4">
                    {{ t('auth.register.home_page_link') }}
                </TextLink>
            </div>
        </template>
    </AuthBase>
</template>
