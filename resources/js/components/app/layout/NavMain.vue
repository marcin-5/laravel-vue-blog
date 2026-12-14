<script lang="ts" setup>
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type AppPageProps, type NavItem } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ items: NavItem[] }>();

const page = usePage<AppPageProps>();
const userPermissions = computed(() => page.props.auth.user?.can ?? {});

function getAvailableVariants(item: NavItem) {
    return (item.variants ?? []).filter((variant) => {
        return !variant.roles || variant.roles.length === 0 || variant.roles.some((permission) => userPermissions.value[permission]);
    });
}

function getVariantValue(item: NavItem): string {
    const availableVariants = getAvailableVariants(item);
    const storedVariant = getStoredVariant(item, availableVariants);
    const activeVariant = availableVariants.find((variant) => getPathname(variant.href) === getPathname(page.url));

    return (
        storedVariant ?? activeVariant?.value ?? availableVariants.find((variant) => variant.value === item.defaultVariant)?.value ?? availableVariants[0]?.value ?? ''
    );
}

function getStoredVariant(item: NavItem, availableVariants: NonNullable<NavItem['variants']>): string | undefined {
    if (availableVariants.length < 2 || typeof window === 'undefined') {
        return undefined;
    }

    try {
        const storedValue = window.localStorage.getItem(getVariantStorageKey(item));

        return availableVariants.find((variant) => variant.value === storedValue)?.value;
    } catch {
        return undefined;
    }
}

function getVariantStorageKey(item: NavItem): string {
    return `nav-variant:${getPathname(item.href)}`;
}

function getVariantHref(item: NavItem): string {
    return getAvailableVariants(item).find((variant) => variant.value === getVariantValue(item))?.href ?? item.href;
}

function isItemActive(item: NavItem): boolean {
    return item.href === page.url || item.variants?.some((variant) => getPathname(variant.href) === getPathname(page.url)) === true;
}

function getPathname(href: string): string {
    return href.split(/[?#]/, 1)[0];
}

function navigateToVariant(item: NavItem, value: unknown): void {
    const variant = getAvailableVariants(item).find((availableVariant) => availableVariant.value === value);

    if (variant) {
        const availableVariants = getAvailableVariants(item);

        if (availableVariants.length > 1 && typeof window !== 'undefined') {
            try {
                window.localStorage.setItem(getVariantStorageKey(item), variant.value);
            } catch {}
        }

        router.visit(variant.href);
    }
}

const visibleItems = computed(() => {
    return props.items.filter((item) => {
        if (item.variants) {
            return getAvailableVariants(item).length > 0;
        }
        if (!item.roles || item.roles.length === 0) return true;
        return item.roles.some((permission) => userPermissions.value[permission]);
    });
});
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Platform</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in visibleItems" :key="item.title" class="flex items-center">
                <SidebarMenuButton
                    :class="isItemActive(item) ? 'cursor-default' : 'cursor-pointer'"
                    :is-active="isItemActive(item)"
                    :tooltip="item.title"
                    as-child
                >
                    <template v-if="item.disabled">
                        <div aria-disabled="true" class="pointer-events-none flex items-center gap-2 opacity-50 select-none">
                            <component :is="item.icon" />
                            <span>{{ item.title }}</span>
                        </div>
                    </template>
                    <template v-else>
                        <Link :href="item.variants ? getVariantHref(item) : item.href" :method="item.method ?? 'get'">
                            <component :is="item.icon" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </template>
                </SidebarMenuButton>
                <Select
                    v-if="item.variants && getAvailableVariants(item).length > 1"
                    :model-value="getVariantValue(item)"
                    @update:model-value="navigateToVariant(item, $event)"
                >
                    <SelectTrigger :aria-label="item.title" class="h-8 w-24">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="variant in getAvailableVariants(item)" :key="variant.value" :value="variant.value">
                            {{ variant.title }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
