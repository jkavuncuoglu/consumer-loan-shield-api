<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

type PostLink = { id: number | string; title: string; slug: string };

const props = defineProps<{
    posts?: PostLink[];
}>();

const items = computed(() =>
    props.posts && props.posts.length
        ? props.posts
        : [
              { id: 'p1', title: 'How to negotiate your APR', slug: 'negotiate-apr' },
              { id: 'p2', title: 'Avoiding hidden dealer fees', slug: 'hidden-dealer-fees' },
              { id: 'p3', title: 'Used vs new: total cost', slug: 'used-vs-new' },
          ],
);
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <h3 class="mb-2 text-sm font-medium">Popular Posts</h3>
        <ul class="space-y-2">
            <li v-for="p in items" :key="p.id" class="text-sm">
                <Link :href="`/blog/${p.slug}`" class="text-zinc-800 hover:underline dark:text-zinc-100">{{ p.title }}</Link>
            </li>
        </ul>
    </div>
</template>
