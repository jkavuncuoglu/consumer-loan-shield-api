<script setup lang="ts">
import PageHeader from '@/layouts/page/PageHeaderLayout.vue';
import ScrollUp from '@/components/ScrollUp.vue';
import type { BreadcrumbItemType } from '@/types';
import FooterSection from '@/components/pages/FooterSection.vue';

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
    <FooterSection />
</template>
