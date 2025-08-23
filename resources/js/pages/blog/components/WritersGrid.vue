<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
}

const props = defineProps<{
    posts: Post[];
    title?: string;
}>();
</script>

<template>
    <section class="space-y-4">
        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">
            {{ props.title ?? 'For writers' }}
        </h2>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
            <article
                v-for="p in props.posts"
                :key="p.id"
                class="rounded-xl border border-zinc-200 bg-white p-4 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:hover:bg-zinc-900"
            >
                <div class="aspect-[4/3] w-full rounded-md bg-zinc-200 dark:bg-zinc-800" />
                <h3 class="mt-3 leading-tight font-semibold text-zinc-900 dark:text-zinc-50">
                    <Link :href="route('blog.post', p.slug)" class="hover:underline">{{ p.title }}</Link>
                </h3>
                <p v-if="p.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
                    {{ p.excerpt }}
                </p>
            </article>
        </div>
    </section>
</template>
