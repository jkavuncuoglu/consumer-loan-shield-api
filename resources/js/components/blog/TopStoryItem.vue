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
    <article class="rounded-xl border border-zinc-200 bg-white p-4 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:hover:bg-zinc-900">
        <div
            class="flex gap-4"
        >
            <div
                class="hidden h-32 w-32 flex-none rounded-md bg-zinc-200 bg-cover bg-center bg-no-repeat md:block dark:bg-zinc-800"
                :style="{ backgroundImage: post.primary_image ? `url('${post.primary_image}')` : undefined }"
            />
            <div class="min-w-0">
                <h3 class="font-semibold text-zinc-900 dark:text-zinc-50">
                    <Link :href="hrefFor(post)" class="hover:underline">
                        {{ post.title }}
                    </Link>
                </h3>
            </div>
        </div>
        <p v-if="post.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
            {{ post.excerpt }}
        </p>
        <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
            {{ dateStr(post) }}
        </div>
    </article>
</template>
