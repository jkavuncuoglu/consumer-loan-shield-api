<script setup lang="ts">
import PageHeader from '@/layouts/page/PageHeaderLayout.vue';
import PageFooter from '@/layouts/page/PageFooterLayout.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <PageHeader :breadcrumbs="breadcrumbs" />
    <slot />
    <PageFooter />
</template>
