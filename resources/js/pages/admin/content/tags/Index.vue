<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';

interface Tag {
    id: number;
    name: string;
    slug: string;
}

const props = defineProps<{ tags: { data: Tag[] } }>();
</script>

<template>
    <AdminLayout title="Tags">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Tags</h1>
                <Link :href="route('admin.content.tags.create')" class="rounded bg-primary px-3 py-2 text-white">New Tag</Link>
            </div>

            <div class="grid gap-2">
                <div
                    v-for="t in props.tags.data"
                    :key="t.id"
                    class="flex items-center justify-between rounded border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900"
                >
                    <div>
                        <div class="font-medium">{{ t.name }}</div>
                        <div class="text-xs text-muted-foreground">Slug: {{ t.slug }}</div>
                    </div>
                    <div class="flex gap-2">
                        <Link
                            :href="route('admin.content.tags.edit', t.id)"
                            class="rounded border border-zinc-200 px-2 py-1 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                            >Edit</Link
                        >
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
