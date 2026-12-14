<script lang="ts" setup>
import InputError from '@/components/shared/forms/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useUserPermissions } from '@/composables/app/admin/useUserPermissions';
import { useForm } from '@inertiajs/vue3';
import type { Role } from '@/types/admin.types';
import { computed } from 'vue';
import { store as storeUser } from '@/routes/admin/users';

const props = defineProps<{
    currentUserIsAdmin?: boolean;
    roles: Role[];
}>();

const createForm = useForm({
    name: '' as string,
    email: '' as string,
    password: '' as string,
    role: 'user' as Role,
    blog_quota: 0 as number | null,
});

const { canEditQuotaByRole } = useUserPermissions({
    currentUserIsAdmin: props.currentUserIsAdmin,
});

const canEditNewQuota = computed(() => canEditQuotaByRole(createForm.role));

function submitCreate() {
    const payload: Record<string, unknown> = {
        name: createForm.name,
        email: createForm.email,
        password: createForm.password,
        role: createForm.role,
    };

    if (canEditNewQuota.value) {
        payload.blog_quota = createForm.blog_quota ?? (createForm.role === 'blogger' ? 1 : 0);
    }

    createForm
        .transform(() => payload)
        .post(storeUser.url(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                createForm.reset();
                createForm.role = 'user';
                createForm.blog_quota = 0;
            },
        });
}
</script>

<template>
    <div class="mb-6 rounded-md border border-dashed p-4">
        <div class="mb-2 text-sm font-medium">{{ $t('admin.users.create.title') }}</div>
        <form class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="submitCreate">
            <div>
                <Input
                    id="new-name"
                    v-model="createForm.name"
                    :placeholder="$t('admin.users.create.name')"
                    class="w-full rounded-md border bg-background px-2 py-1 text-foreground"
                    required
                    type="text"
                />
                <InputError :message="createForm.errors.name" />
            </div>
            <div>
                <Input
                    id="new-email"
                    v-model="createForm.email"
                    :placeholder="$t('admin.users.create.email')"
                    class="w-full rounded-md border bg-background px-2 py-1 text-foreground"
                    required
                    type="email"
                />
                <InputError :message="createForm.errors.email" />
            </div>
            <div>
                <Input
                    id="new-password"
                    v-model="createForm.password"
                    :placeholder="$t('admin.users.create.password')"
                    class="w-full rounded-md border bg-background px-2 py-1 text-foreground"
                    required
                    type="password"
                />
                <InputError :message="createForm.errors.password" />
            </div>
            <div>
                <Select v-model="createForm.role">
                    <SelectTrigger class="h-8.5 w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="r in roles" :key="r" :value="r">{{ $t('admin.users.roles.' + r) }}</SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="createForm.errors.role" />
            </div>
            <div>
                <Input
                    id="new-blog-quota"
                    :model-value="createForm.blog_quota ?? ''"
                    :disabled="!canEditNewQuota"
                    :placeholder="$t('admin.users.create.blog_quota')"
                    class="w-full rounded-md border bg-background px-2 py-1 text-foreground"
                    min="0"
                    type="number"
                    @update:model-value="createForm.blog_quota = $event === '' ? null : Number($event)"
                />
                <InputError :message="createForm.errors.blog_quota" />
            </div>
            <div class="flex items-center">
                <Button :disabled="createForm.processing" size="sm" type="submit" variant="constructive">
                    {{ $t('admin.users.actions.create') }}
                </Button>
            </div>
        </form>
    </div>
</template>
