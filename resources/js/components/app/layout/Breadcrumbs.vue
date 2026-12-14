<script lang="ts" setup>
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

interface BreadcrumbItemType {
    title: string;
    href?: string;
}

const props = defineProps<{
    breadcrumbs: BreadcrumbItemType[];
}>();

const renderedBreadcrumbs = computed(() => {
    const lastIndex = props.breadcrumbs.length - 1;

    return props.breadcrumbs.map((item, index) => ({
        ...item,
        key: JSON.stringify([item.href, item.title]),
        isLast: index === lastIndex,
    }));
});
</script>

<template>
    <Breadcrumb>
        <BreadcrumbList class="font-nav">
            <template v-for="item in renderedBreadcrumbs" :key="item.key">
                <BreadcrumbItem>
                    <template v-if="item.isLast">
                        <BreadcrumbPage>{{ item.title }}</BreadcrumbPage>
                    </template>
                    <template v-else>
                        <BreadcrumbLink as-child>
                            <Link :href="item.href ?? '#'">{{ item.title }}</Link>
                        </BreadcrumbLink>
                    </template>
                </BreadcrumbItem>
                <BreadcrumbSeparator v-if="!item.isLast" />
            </template>
        </BreadcrumbList>
    </Breadcrumb>
</template>
