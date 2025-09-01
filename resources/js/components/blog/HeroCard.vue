<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import MarkdownIt from 'markdown-it';
import { computed } from 'vue';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
    primary_image?: string | null;
    content?: string | null;
}

const props = defineProps<{
    post: Post;
}>();

console.log(props.post);
const href = computed(() => route('blog.post', props.post.slug));

const dateStr = computed(() => (props.post.published_at ? new Date(props.post.published_at).toLocaleDateString() : ''));

const md = new MarkdownIt({
    html: false, // prevent raw HTML injection
    linkify: true,
    breaks: true,
});

const contentHtml = computed(() => (props.post?.content ? md.render(props.post.content) : ''));
</script>

<template>
    <article
        class="relative col-span-1 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm md:col-span-2 dark:border-zinc-800 dark:bg-zinc-950"
    >
        <Link :href="href" class="group block h-full">
            <div class="aspect-[16/9] w-full overflow-hidden">
                <div
                    v-if="!post.primary_image"
                    class="h-full w-full bg-gradient-to-br from-emerald-200 via-purple-200 to-pink-200 transition group-hover:scale-105 dark:from-zinc-800 dark:via-zinc-700 dark:to-zinc-800"
                />
                <div
                    v-else
                    class="aspect-video w-full rounded-md bg-zinc-200 bg-contain bg-center bg-no-repeat dark:bg-zinc-800"
                    :style="{ backgroundImage: `url('${post.primary_image}')` }"
                />
            </div>
            <div class="p-6 sm:p-8">
                <h2 class="text-2xl leading-snug font-bold tracking-tight text-zinc-900 group-hover:underline dark:text-zinc-50">
                    {{ post.title }}
                </h2>
                <p v-if="post.excerpt" class="mt-2 line-clamp-3 text-zinc-600 dark:text-zinc-300">
                    {{ post.excerpt }}
                </p>
                <div class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ dateStr }}
                </div>
                <div v-if="contentHtml" class="mt-2 line-clamp-3 text-zinc-600 dark:text-zinc-300" v-html="contentHtml" />
            </div>
        </Link>
    </article>
</template>
