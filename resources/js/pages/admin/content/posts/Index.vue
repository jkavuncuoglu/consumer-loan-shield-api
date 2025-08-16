<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';

interface Category {
    id: number;
    name: string;
}
interface Tag {
    id: number;
    name: string;
}
interface Author {
    id: number;
    name?: string;
    email?: string;
}
interface Post {
    id: number;
    title: string;
    status: string;
    slug: string;
    published_at?: string | null;
    category?: Category | null;
    author?: Author | null;
}

interface Props {
    posts: { data: Post[]; links: any[] };
    filters: { status?: string | null; category_id?: number | null; q?: string | null };
    statuses: string[];
    categories: Category[];
}

const props = defineProps<Props>();
</script>

<template>
    <AdminLayout title="Posts">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Posts</h1>
                <Link :href="route('admin.content.posts.create')" class="rounded bg-primary px-3 py-2 text-white">New Post</Link>
            </div>

            <div class="grid gap-2">
                <div v-for="post in props.posts.data" :key="post.id" class="flex items-center justify-between rounded border p-4">
                    <div>
                        <div class="font-medium">{{ post.title }}</div>
                        <div class="text-xs text-muted-foreground">Status: {{ post.status }} · Slug: {{ post.slug }}</div>
                    </div>
                    <div class="flex gap-2">
                        <Link :href="route('admin.content.posts.edit', post.id)" class="rounded border px-2 py-1">Edit</Link>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
