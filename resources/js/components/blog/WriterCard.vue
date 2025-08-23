<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    primary_image?: string | null;
}

const props = defineProps<{ post: Post }>();

function hrefFor(p: Post) {
    return route('blog.post', p.slug);
}
</script>

<template>
    <article class="rounded-xl border border-zinc-200 bg-white p-4 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:hover:bg-zinc-900">
        <div
            class="aspect-video w-full rounded-md bg-zinc-200 bg-contain bg-center bg-no-repeat dark:bg-zinc-800"
            :style="{ backgroundImage: post.primary_image ? `url('${post.primary_image}')` : undefined }"
        />
        <h3 class="mt-3 leading-tight font-semibold text-zinc-900 dark:text-zinc-50">
            <Link :href="hrefFor(post)" class="hover:underline">{{ post.title }}</Link>
        </h3>
        <p v-if="post.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
            {{ post.excerpt }}
        </p>
    </article>
</template>
