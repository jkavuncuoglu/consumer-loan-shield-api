<script setup lang="ts">
import { computed } from 'vue';
import BlogLayout from '@/layouts/BlogLayout.vue';
import AuthorCard from '@/components/blog/AuthorCard.vue';
import MarkdownIt from 'markdown-it';

const props = defineProps<{
    post: {
        title: string;
        author: { name: string; avatar?: string | null; bio?: string | null; title?: string | null };
        published_at: string;
        read_time: number;
        content: string; // Markdown string (or legacy HTML)
        tags?: Array<{ name: string; slug: string }>;
    }
}>();

const formatDate = (d: string) => new Date(d).toLocaleDateString();

const md = new MarkdownIt({
  html: false,
  linkify: true,
  breaks: true,
});

// Render markdown to HTML. If legacy HTML is stored, render as-is.
const contentHtml = computed(() => {
  const raw = props.post?.content || '';
  const looksLikeHtml = raw.trim().startsWith('<');
  return looksLikeHtml ? raw : md.render(raw);
});
</script>

<template>
    <BlogLayout>
        <article>
            <h1 class="mb-6 text-4xl font-bold tracking-tight md:text-5xl">
                {{ post.title }}
            </h1>

            <div class="mb-8 flex flex-wrap items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                <span>{{ post.author.name }}</span><span>·</span>
                <span>{{ formatDate(post.published_at) }}</span><span>·</span>
                <span>{{ post.read_time }} min read</span>
            </div>

            <div class="blog-content">
                <div v-html="contentHtml" />
            </div>

            <div v-if="post.tags?.length" class="mt-10 flex flex-wrap gap-2">
                <RouterLink
                    v-for="t in post.tags"
                    :key="t.slug"
                    :to="`/blog/tag/${t.slug}`"
                    class="rounded-full border border-gray-300 px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >#{{ t.name }}</RouterLink>
            </div>

            <section class="mt-12 border-t border-gray-200 pt-8 dark:border-gray-800">
                <h3 class="mb-4 text-lg font-semibold">About the author</h3>
                <AuthorCard :author="post.author" />
            </section>
        </article>
    </BlogLayout>
</template>

<style>
/* Blog content typography — limited to .blog-content only */
.blog-content {
  line-height: 1.75;
}
.blog-content h1 {
  margin: 1.5rem 0 0.75rem;
  font-weight: 800;
  font-size: 2.25rem; /* ~text-4xl */
  line-height: 1.2;
}
.blog-content h2 {
  margin: 1.25rem 0 0.5rem;
  font-weight: 700;
  font-size: 1.875rem; /* ~text-3xl */
  line-height: 1.25;
}
.blog-content h3 {
  margin: 1rem 0 0.5rem;
  font-weight: 700;
  font-size: 1.375rem; /* ~text-xl+ */
  line-height: 1.3;
}
.blog-content p {
  margin: 0.9rem 0;
}
.blog-content a {
  color: #2563eb; /* blue-600 */
  text-decoration: underline;
}
html.dark .blog-content a {
  color: #60a5fa; /* blue-400 */
}
.blog-content ul,
.blog-content ol {
  margin: 0.75rem 0 0.75rem 1.25rem;
}
.blog-content ul {
  list-style: disc;
}
.blog-content ol {
  list-style: decimal;
}
.blog-content blockquote {
  margin: 1rem 0;
  padding: 0.5rem 1rem;
  border-left: 4px solid #e4e4e7; /* zinc-200 */
  color: #3f3f46; /* zinc-700 */
  background: #fafafa; /* zinc-50 */
  border-radius: 6px;
}
html.dark .blog-content blockquote {
  border-left-color: #3f3f46; /* zinc-700 */
  color: #d4d4d8; /* zinc-300 */
  background: #0b0b0c; /* near zinc-950 */
}
.blog-content img {
  border-radius: 0.75rem;
  box-shadow: 0 8px 24px rgba(0,0,0,.08);
  max-width: 100%;
  height: auto;
}
html.dark .blog-content img {
  box-shadow: 0 8px 24px rgba(0,0,0,.45);
}
.blog-content code {
  background: #f4f4f5; /* zinc-100 */
  padding: 0.125rem 0.375rem;
  border-radius: 0.375rem;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
}
html.dark .blog-content code {
  background: #27272a; /* zinc-800 */
}
.blog-content pre {
  background: #0a0a0a;
  color: #e5e7eb;
  padding: 1rem;
  border-radius: 0.5rem;
  overflow: auto;
}
</style>
