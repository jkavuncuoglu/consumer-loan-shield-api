<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
}

const props = defineProps<{
    posts: Post[];
}>();

function dateStr(date?: string | null) {
    return date ? new Date(date).toLocaleDateString() : '';
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <article
            v-for="p in props.posts"
            :key="p.id"
            class="flex gap-4 rounded-xl border border-zinc-200 bg-white p-4 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:hover:bg-zinc-900"
        >
            <div class="hidden h-20 w-32 flex-none rounded-md bg-zinc-200 md:block dark:bg-zinc-800" />
            <div class="min-w-0">
                <h3 class="font-semibold text-zinc-900 dark:text-zinc-50">
                    <Link :href="route('blog.post', p.slug)" class="hover:underline">
                        {{ p.title }}
                    </Link>
                </h3>
                <p v-if="p.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
                    {{ p.excerpt }}
                </p>
                <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ dateStr(p.published_at) }}
                </div>
            </div>
        </article>
    </div>
</template>
