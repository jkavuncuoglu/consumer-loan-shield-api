<script setup lang="ts">
import PageHeader from '@/layouts/page/PageHeaderLayout.vue';
import PageFooter from '@/layouts/page/PageFooterLayout.vue';
import ScrollUp from '@/components/ScrollUp.vue';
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
    <slot />
    <ScrollUp />
    <PageFooter />
</template>
