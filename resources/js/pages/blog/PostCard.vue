<script setup lang="ts">
import { computed } from 'vue';
import BlogLayout from '@/layouts/BlogLayout.vue';
import MarkdownIt from 'markdown-it';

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
        <div class="rounded-lg p-4 border border-transparent hover:border-gray-200
              dark:hover:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/40 transition">
            <RouterLink :to="`/blog/${post.slug}`" class="block">
                <h2 class="text-2xl font-semibold mb-2">{{ post.title }}</h2>
                <p class="text-gray-600 dark:text-gray-400 mb-3 line-clamp-3">{{ post.excerpt }}</p>
                <div class="flex items-center text-sm text-gray-500 dark:text-gray-400 gap-2">
                    <span>{{ post.author.first_name }} {{ post.author.last_name }}</span><span>·</span>
                    <span>{{ formatDate(post.published_at) }}</span><span>·</span>
                    <span>{{ readTime }} min read</span>
                </div>
            </RouterLink>
        </div>
    </BlogLayout>
</template>

<style scoped></style>
