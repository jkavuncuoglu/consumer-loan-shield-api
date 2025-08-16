<script setup lang="ts">
import BlogLayout from '@/layouts/BlogLayout.vue';
import { Link } from '@inertiajs/vue3';

interface Post {
  id: number;
  title: string;
  slug: string;
  excerpt?: string | null;
  published_at?: string | null;
}

interface Category {
  id: number;
  name: string;
  slug: string;
}

const props = defineProps<{
  category: Category;
  posts: { data: Post[] };
}>();
</script>

<template>
  <BlogLayout>
    <div class="container mx-auto space-y-6 p-6">
      <h1 class="text-2xl font-bold">Category: {{ props.category.name }}</h1>

      <div class="grid gap-4">
        <article v-for="p in props.posts.data" :key="p.id" class="rounded border p-4">
          <h2 class="text-lg font-semibold">
            <Link :href="route('blog.post', p.slug)">{{ p.title }}</Link>
          </h2>
          <p v-if="p.excerpt" class="mt-1 text-sm text-muted-foreground">{{ p.excerpt }}</p>
        </article>
      </div>

      <div v-if="!props.posts.data.length" class="text-sm text-muted-foreground">
        No posts in this category yet.
      </div>
    </div>
  </BlogLayout>
</template>
