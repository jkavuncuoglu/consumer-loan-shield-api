<script setup lang="ts">
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import { FileSlidersIcon } from 'lucide-vue-next';

interface BreadcrumbItemType {
    title: string;
    href?: string;
}

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItemType[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);



const resolvedBreadcrumbs = computed<BreadcrumbItemType[]>(() => {
    if (props.breadcrumbs && props.breadcrumbs.length) return props.breadcrumbs;

    const segments = window.location.pathname.split('/').filter(Boolean);
    return segments.map((segment, index) => ({
        title: segment.charAt(0).toUpperCase() + segment.slice(1),
        href: '/' + segments.slice(0, index + 1).join('/'),
    }));
});

</script>

<template>
    <Breadcrumb class="container mx-auto p-4">
        <BreadcrumbList>
            <template v-for="(item, index) in resolvedBreadcrumbs" :key="index">
                <BreadcrumbItem>
                    <template v-if="index === resolvedBreadcrumbs.length - 1">
                        <BreadcrumbPage>{{ item.title }}</BreadcrumbPage>
                    </template>
                    <template v-else>
                        <BreadcrumbLink as-child>
                            <Link :href="item.href ?? '#'">
                                <span v-if="item.title.toLowerCase() !== 'admin'">{{ item.title }}</span>
                                <FileSlidersIcon class="w-4 h-4 ml-2" v-else/>
                            </Link>
                        </BreadcrumbLink>
                    </template>
                </BreadcrumbItem>
                <BreadcrumbSeparator v-if="index !== resolvedBreadcrumbs.length - 1" />
            </template>
        </BreadcrumbList>
    </Breadcrumb>
</template>
