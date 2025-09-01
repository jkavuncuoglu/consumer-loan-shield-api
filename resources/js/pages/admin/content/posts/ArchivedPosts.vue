<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { RotateCcw, Trash2 } from 'lucide-vue-next';

interface Category {
  id: number;
  name: string;
}
interface Author {
  id: number;
  name?: string;
  email?: string;
}
interface Post {
  id: number;
  title: string;
  status: string;
  slug: string;
  deleted_at?: string | null;
  category?: Category | null;
  author?: Author | null;
  primary_image?: string | null;
  og_image_url?: string | null;
  twitter_image_url?: string | null;
}

interface Props {
  items: { data: Post[]; links: any[] };
}

const props = defineProps<Props>();

function previewFor(p: Post): string | null {
  return (p.primary_image as string) ?? (p.og_image_url as string) ?? (p.twitter_image_url as string) ?? null;
}

function restore(post: Post) {
  if (!confirm('Restore this post to Active?')) return;
  router.post(route('admin.content.posts.restore', post.id), {}, { preserveScroll: true });
}

function hardDelete(post: Post) {
  if (!confirm('Permanently delete this post? This action cannot be undone.')) return;
  router.delete(route('admin.content.posts.force-destroy', post.id), { preserveScroll: true });
}
</script>

<template>
  <div class="grid gap-2">
    <div
      v-for="post in props.items.data"
      :key="post.id"
      class="flex items-center justify-between rounded border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900"
    >
      <div class="flex items-center gap-4">
        <div class="h-14 w-24 overflow-hidden rounded border border-zinc-200 dark:border-zinc-700">
          <img v-if="previewFor(post)" :src="previewFor(post)!" alt="" class="h-full w-full object-cover" loading="lazy" />
          <div v-else class="flex h-full w-full items-center justify-center bg-zinc-100 text-xs text-zinc-400 dark:bg-zinc-800 dark:text-zinc-500">
            No image
          </div>
        </div>
        <div>
          <div class="font-medium">{{ post.title }}</div>
          <div class="text-xs text-muted-foreground">Slug: {{ post.slug }} · Archived at: {{ post.deleted_at }}</div>
        </div>
      </div>
      <div class="flex gap-2">
        <button
          type="button"
          @click="restore(post)"
          class="inline-flex items-center gap-1 rounded border border-emerald-200 px-2 py-1 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-700/50 dark:text-emerald-300 dark:hover:bg-emerald-950/30"
        >
          <RotateCcw class="h-4 w-4" />
          <span>Restore</span>
        </button>
        <button
          type="button"
          @click="hardDelete(post)"
          class="inline-flex items-center gap-1 rounded border border-red-200 px-2 py-1 text-red-700 hover:bg-red-50 dark:border-red-700/50 dark:text-red-300 dark:hover:bg-red-950/30"
        >
          <Trash2 class="h-4 w-4" />
          <span>Delete</span>
        </button>
      </div>
    </div>
  </div>
</template>
