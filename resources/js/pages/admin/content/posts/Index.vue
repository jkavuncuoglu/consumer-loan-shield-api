<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';
import ActivePosts from './ActivePosts.vue';
import ArchivedPosts from './ArchivedPosts.vue';
import { ref } from 'vue';

interface Category {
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
    slug: string;
    status: string;
    published_at?: string | null;
    deleted_at?: string | null;
    category?: Category | null;
    author?: Author | null;
    // Optional image fields used for preview
    og_image?: string | null;
    image?: string | null;
    cover_image?: string | null;
    primary_image?: string | null;
    og_image_url?: string | null;
    twitter_image_url?: string | null;
}

interface Paginator<T> { data: T[]; links: any[] }

interface Props {
    posts: Paginator<Post>; // active
    archived: Paginator<Post>; // soft-deleted
    filters: { status?: string | null; category_id?: number | null; q?: string | null };
    statuses: string[];
    categories: Category[];
}

const props = defineProps<Props>();
const activeTab = ref<'active' | 'archived'>('active');
</script>

<template>
    <AdminLayout title="Posts">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Posts</h1>
                <Link :href="route('admin.content.posts.create')" class="rounded bg-primary px-3 py-2 text-white">New Post</Link>
            </div>

            <!-- Tabs -->
            <div class="border-b border-zinc-200 dark:border-zinc-800">
                <nav class="-mb-px flex gap-6">
                    <button
                        type="button"
                        class="border-b-2 px-2 py-2 text-sm"
                        :class="activeTab === 'active' ? 'border-primary text-primary' : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        @click="activeTab = 'active'"
                    >
                        Active Posts
                    </button>
                    <button
                        type="button"
                        class="border-b-2 px-2 py-2 text-sm"
                        :class="activeTab === 'archived' ? 'border-primary text-primary' : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        @click="activeTab = 'archived'"
                    >
                        Archived Posts
                    </button>
                </nav>
            </div>

            <div v-if="activeTab === 'active'">
                <ActivePosts :items="props.posts" />
            </div>
            <div v-else>
                <ArchivedPosts :items="props.archived" />
            </div>
        </div>
    </AdminLayout>
</template>
