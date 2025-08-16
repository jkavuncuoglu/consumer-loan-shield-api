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

const props = defineProps<{
  q: string;
  posts: { data: Post[] };
}>();
</script>

<template>
  <BlogLayout>
    <div class="container mx-auto space-y-6 p-6">
      <h1 class="text-2xl font-bold">Search</h1>
      <p v-if="props.q" class="text-sm text-muted-foreground">Results for "{{ props.q }}"</p>

      <div class="grid gap-4">
        <article v-for="p in props.posts.data" :key="p.id" class="rounded border p-4">
          <h2 class="text-lg font-semibold">
            <Link :href="route('blog.post', p.slug)">{{ p.title }}</Link>
          </h2>
          <p v-if="p.excerpt" class="mt-1 text-sm text-muted-foreground">{{ p.excerpt }}</p>
        </article>
      </div>

      <div v-if="!props.posts.data.length" class="text-sm text-muted-foreground">
        No results found.
      </div>
    </div>
  </BlogLayout>
</template>
