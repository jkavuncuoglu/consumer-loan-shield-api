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
    // Optional image fields used for preview
    og_image?: string | null;
    image?: string | null;
    cover_image?: string | null;
}

interface Props {
    posts: { data: Post[]; links: any[] };
    filters: { status?: string | null; category_id?: number | null; q?: string | null };
    statuses: string[];
    categories: Category[];
}

const props = defineProps<Props>();

function previewFor(p: Post): string | null {
    return (p.primary_image as string) ?? (p.og_image_url as string) ?? (p.twitter_image_url as string) ?? null;
}
</script>

<template>
    <AdminLayout title="Posts">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Posts</h1>
                <Link :href="route('admin.content.posts.create')" class="rounded bg-primary px-3 py-2 text-white">New Post</Link>
            </div>

            <div class="grid gap-2">
                <div
                    v-for="post in props.posts.data"
                    :key="post.id"
                    class="flex items-center justify-between rounded border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900"
                >
                    <div class="flex items-center gap-4">
                        <div class="h-14 w-24 overflow-hidden rounded border border-zinc-200 dark:border-zinc-700">
                            <img
                                v-if="previewFor(post)"
                                :src="previewFor(post)!"
                                alt=""
                                class="h-full w-full object-cover"
                                loading="lazy"
                            />
                            <div v-else class="flex h-full w-full items-center justify-center bg-zinc-100 text-xs text-zinc-400 dark:bg-zinc-800 dark:text-zinc-500">
                                No image
                            </div>
                        </div>
                        <div>
                            <div class="font-medium">{{ post.title }}</div>
                            <div class="text-xs text-muted-foreground">
                                Status: {{ post.status }} · Slug: {{ post.slug }}
                            </div>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <Link :href="route('admin.content.posts.edit', post.id)" class="rounded border border-zinc-200 px-2 py-1 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">Edit</Link>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
