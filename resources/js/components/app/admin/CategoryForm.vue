<script lang="ts" setup>
import InputError from '@/components/shared/forms/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { i18n } from '@/i18n';
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { store as storeCategory } from '@/routes/admin/categories';

const { t } = useI18n();

const props = defineProps<{
    supportedLocales: readonly string[];
}>();

const createForm = useForm({
    name: '' as string,
    locale: ((i18n.global.locale.value as string) || 'en') as string,
});

function submitCreate() {
    createForm.post(storeCategory.url(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            const current = (i18n.global.locale.value as string) || 'en';
            createForm.reset();
            createForm.locale = current;
        },
    });
}
</script>

<template>
    <div class="rounded-md border border-sidebar-border/70 p-4">
        <h2 class="mb-3 text-lg font-semibold">{{ t('admin.categories.create_heading') }}</h2>
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="submitCreate">
            <div>
                <label class="mb-1 block text-sm font-medium" for="new-locale">{{ t('admin.categories.language_label') }}</label>
                <Select v-model="createForm.locale">
                    <SelectTrigger id="new-locale" class="h-10 w-[100px]">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="loc in props.supportedLocales" :key="`new-${loc}`" :value="loc">
                            {{ loc.toUpperCase() }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="createForm.errors.locale" />
            </div>
            <div class="min-w-64">
                <label class="mb-1 block text-sm font-medium" for="new-name">{{ t('admin.categories.name_label') }}</label>
                <Input id="new-name" v-model="createForm.name" class="block w-full rounded-md border px-3 py-2" required type="text" />
                <InputError :message="createForm.errors.name" />
            </div>
            <div>
                <Button :disabled="createForm.processing" type="submit" variant="constructive">
                    {{ createForm.processing ? t('admin.categories.creating_button') : t('admin.categories.create_button') }}
                </Button>
            </div>
        </form>
    </div>
</template>
