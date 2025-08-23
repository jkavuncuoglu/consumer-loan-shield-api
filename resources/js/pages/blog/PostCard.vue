<script setup lang="ts">
import BlogLayout from '@/layouts/BlogLayout.vue';
import MarkdownIt from 'markdown-it';
import { computed } from 'vue';

const props = defineProps<{ post: any }>();
const formatDate = (d: string) => new Date(d).toLocaleDateString();

const md = new MarkdownIt({ html: false, linkify: true, breaks: true });

const readTime = computed(() => {
    const raw = props.post?.content || '';
    if (!raw.trim()) {
        // Fallback to provided read_time if available (e.g., list pages without full content)
        return props.post?.read_time ?? 1;
    }
    const looksLikeHtml = raw.trim().startsWith('<');
    const html = looksLikeHtml ? raw : md.render(raw);
    const text = html.replace(/<[^>]*>/g, ' ').replace(/&[a-zA-Z#0-9]+;/g, ' ');
    const words = (text.trim().match(/\S+/g) || []).length;
    return Math.max(1, Math.ceil(words / 200));
});
</script>

<template>
    <BlogLayout>
        <div
            class="rounded-lg border border-transparent p-4 transition hover:border-gray-200 hover:bg-gray-50 dark:hover:border-gray-800 dark:hover:bg-gray-900/40"
        >
            <RouterLink :to="`/blog/${post.slug}`" class="block">
                <h2 class="mb-2 text-2xl font-semibold">{{ post.title }}</h2>
                <p class="mb-3 line-clamp-3 text-gray-600 dark:text-gray-400">{{ post.excerpt }}</p>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span>{{ post.author.first_name }} {{ post.author.last_name }}</span
                    ><span>·</span> <span>{{ formatDate(post.published_at) }}</span
                    ><span>·</span>
                    <span>{{ readTime }} min read</span>
                </div>
            </RouterLink>
        </div>
    </BlogLayout>
</template>

<style scoped></style>
