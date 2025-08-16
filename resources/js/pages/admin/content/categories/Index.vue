<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';

interface Category {
    id: number;
    name: string;
    slug: string;
}

const props = defineProps<{ categories: { data: Category[] } }>();
</script>

<template>
    <AdminLayout title="Categories">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Categories</h1>
                <Link :href="route('admin.content.categories.create')" class="rounded bg-primary px-3 py-2 text-white">New Category</Link>
            </div>

            <div class="grid gap-2">
                <div v-for="c in props.categories.data" :key="c.id" class="flex items-center justify-between rounded border p-4">
                    <div>
                        <div class="font-medium">{{ c.name }}</div>
                        <div class="text-xs text-muted-foreground">Slug: {{ c.slug }}</div>
                    </div>
                    <div class="flex gap-2">
                        <Link :href="route('admin.content.categories.edit', c.id)" class="rounded border px-2 py-1">Edit</Link>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
