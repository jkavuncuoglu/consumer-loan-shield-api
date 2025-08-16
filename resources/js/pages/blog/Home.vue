<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface Post { id:number; title:string; slug:string; excerpt?:string|null; published_at?:string|null }

const props = defineProps<{ posts: { data: Post[] } }>();
</script>

<template>
  <div class="container mx-auto p-6 space-y-6">
    <h1 class="text-2xl font-bold">Latest Posts</h1>

    <div class="grid gap-4">
      <article v-for="p in props.posts.data" :key="p.id" class="border rounded p-4">
        <h2 class="text-lg font-semibold">
          <Link :href="route('blog.post', p.slug)">{{ p.title }}</Link>
        </h2>
        <p v-if="p.excerpt" class="text-sm text-muted-foreground mt-1">{{ p.excerpt }}</p>
      </article>
    </div>
  </div>
</template>
