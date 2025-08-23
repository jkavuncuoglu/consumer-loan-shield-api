<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
}

const props = defineProps<{ post: Post }>();

function hrefFor(p: Post) {
    return route('blog.post', p.slug);
}
function dateStr(p: Post) {
    return p.published_at ? new Date(p.published_at).toLocaleDateString() : '';
}
</script>

<template>
    <article class="grid gap-4 border-b border-zinc-200 p-6 last:border-b-0 md:grid-cols-[1fr_200px] md:items-center dark:border-zinc-800">
        <div>
            <h3 class="font-semibold text-zinc-900 dark:text-zinc-50">
                <Link :href="hrefFor(post)" class="hover:underline">{{ post.title }}</Link>
            </h3>
            <p v-if="post.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
                {{ post.excerpt }}
            </p>
            <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                {{ dateStr(post) }}
            </div>
        </div>
        <div class="aspect-[4/3] w-full rounded-md bg-zinc-200 dark:bg-zinc-800"></div>
    </article>
</template>
