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
    post: Post;
}>();

function dateStr(date?: string | null) {
    return date ? new Date(date).toLocaleDateString() : '';
}
</script>

<template>
    <article class="relative overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
        <Link :href="route('blog.post', props.post.slug)" class="group block h-full">
            <div class="aspect-[16/9] w-full overflow-hidden">
                <div
                    class="h-full w-full bg-gradient-to-br from-emerald-200 via-purple-200 to-pink-200 transition group-hover:scale-105 dark:from-zinc-800 dark:via-zinc-700 dark:to-zinc-800"
                />
            </div>
            <div class="p-6 sm:p-8">
                <h2 class="text-2xl leading-snug font-bold tracking-tight text-zinc-900 group-hover:underline dark:text-zinc-50">
                    {{ props.post.title }}
                </h2>
                <p v-if="props.post.excerpt" class="mt-2 line-clamp-3 text-zinc-600 dark:text-zinc-300">
                    {{ props.post.excerpt }}
                </p>
                <div class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ dateStr(props.post.published_at) }}
                </div>
            </div>
        </Link>
    </article>
</template>
