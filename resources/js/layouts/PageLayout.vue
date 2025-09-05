<script setup lang="ts">
import FooterSection from '@/components/pages/FooterSection.vue';
import ScrollUp from '@/components/ScrollUp.vue';
import PageHeader from '@/layouts/page/PageHeaderLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import Breadcrumbs from '@/components/Breadcrumbs.vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
    /** If true, render header as fixed/sticky */
    headerFixed?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    headerFixed: false,
});
</script>

<template>
    <PageHeader :breadcrumbs="breadcrumbs" :fixed="props.headerFixed" />
    <main class="mx-auto py-3 bg-white text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <slot />
    </main>

    <ScrollUp />
    <FooterSection />
</template>
