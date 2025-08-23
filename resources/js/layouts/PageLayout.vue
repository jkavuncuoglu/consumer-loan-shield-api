<script setup lang="ts">
import FooterSection from '@/components/pages/FooterSection.vue';
import ScrollUp from '@/components/ScrollUp.vue';
import PageHeader from '@/layouts/page/PageHeaderLayout.vue';
import type { BreadcrumbItemType } from '@/types';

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
    <main class="mx-auto flex  items-center justify-between px-4 py-3 md:px-6 lg:px-8">
        <slot />
    </main>

    <ScrollUp />
    <FooterSection />
</template>
