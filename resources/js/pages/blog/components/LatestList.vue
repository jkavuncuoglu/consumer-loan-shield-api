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
    title?: string;
}>();

function dateStr(date?: string | null) {
    return date ? new Date(date).toLocaleDateString() : '';
}
</script>

<template>
    <section class="mt-12 space-y-4">
        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">
            {{ props.title ?? 'Latest' }}
        </h2>
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
            <article
                v-for="p in props.posts"
                :key="p.id"
                class="grid gap-4 border-b border-zinc-200 p-6 last:border-b-0 md:grid-cols-[1fr_200px] md:items-center dark:border-zinc-800"
            >
                <div>
                    <h3 class="font-semibold text-zinc-900 dark:text-zinc-50">
                        <Link :href="route('blog.post', p.slug)" class="hover:underline">{{ p.title }}</Link>
                    </h3>
                    <p v-if="p.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
                        {{ p.excerpt }}
                    </p>
                    <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                        {{ dateStr(p.published_at) }}
                    </div>
                </div>
                <div class="aspect-[4/3] w-full rounded-md bg-zinc-200 dark:bg-zinc-800"></div>
            </article>
        </div>
    </section>
</template>
