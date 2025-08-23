<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{ title?: string }>();
</script>

<template>
    <AdminLayout :title="title || 'Admin Dashboard'">
        <Head title="Admin Dashboard" />
        <section class="p-6">
            <h1 class="text-2xl font-semibold">Admin Dashboard</h1>
            <p class="mt-2 text-zinc-600 dark:text-zinc-400">Welcome to the administration panel.</p>
        </section>
    </AdminLayout>
</template>
