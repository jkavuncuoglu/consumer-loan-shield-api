<script setup lang="ts">
import BlogLayout from '@/layouts/BlogLayout.vue';
import AuthorCard from '@/components/blog/AuthorCard.vue';

defineProps<{
    post: {
        title: string;
        author: { name: string };
        published_at: string;
        read_time: number;
        content: string; // HTML string
        tags?: Array<{ name: string; slug: string }>;
    }
}>();

const formatDate = (d: string) => new Date(d).toLocaleDateString();
</script>

<template>
    <BlogLayout>
        <article>
            <h1 class="text-4xl md:text-5xl font-bold tracking-tight mb-6">
                {{ post.title }}
            </h1>

            <div class="flex flex-wrap items-center gap-3 text-sm text-gray-600 dark:text-gray-400 mb-8">
                <span>{{ post.author.name }}</span><span>·</span>
                <span>{{ formatDate(post.published_at) }}</span><span>·</span>
                <span>{{ post.read_time }} min read</span>
            </div>

            <div class="prose prose-lg max-w-none
                  prose-img:rounded-xl prose-img:shadow
                  dark:prose-invert">
                <div v-html="post.content" />
            </div>

            <div v-if="post.tags?.length" class="mt-10 flex flex-wrap gap-2">
                <RouterLink
                    v-for="t in post.tags"
                    :key="t.slug"
                    :to="`/blog/tag/${t.slug}`"
                    class="px-3 py-1 rounded-full text-sm border
                 border-gray-300 text-gray-700 hover:bg-gray-100
                 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >#{{ t.name }}</RouterLink>
            </div>

            <section class="mt-12 pt-8 border-t border-gray-200 dark:border-gray-800">
                <h3 class="font-semibold text-lg mb-4">About the author</h3>
                <AuthorCard :author="post.author" />
            </section>
        </article>
    </BlogLayout>
</template>

<style scoped></style>
