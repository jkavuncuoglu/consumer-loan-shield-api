<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AdminSidebar from '@/components/AdminSidebar.vue';
import type { BreadcrumbItemType } from '@/types';
import { Head } from '@inertiajs/vue3';

interface Props {
  title?: string;
  breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
  title: 'Admin',
  breadcrumbs: () => [],
});
</script>

<template>
  <Head :title="title" />
  <AppShell variant="sidebar">
    <AdminSidebar />
    <AppContent variant="sidebar" class="overflow-x-hidden bg-zinc-50 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
      <slot />
    </AppContent>
  </AppShell>
</template>
