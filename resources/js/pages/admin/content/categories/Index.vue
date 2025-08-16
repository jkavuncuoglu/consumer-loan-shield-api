<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface Category { id: number; name: string; slug: string }

const props = defineProps<{ categories: { data: Category[] } }>();
</script>

<template>
  <div class="p-6 space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-xl font-semibold">Categories</h1>
      <Link :href="route('admin.content.categories.create')" class="px-3 py-2 bg-primary text-white rounded">New Category</Link>
    </div>

    <div class="grid gap-2">
      <div v-for="c in props.categories.data" :key="c.id" class="p-4 border rounded flex items-center justify-between">
        <div>
          <div class="font-medium">{{ c.name }}</div>
          <div class="text-xs text-muted-foreground">Slug: {{ c.slug }}</div>
        </div>
        <div class="flex gap-2">
          <Link :href="route('admin.content.categories.edit', c.id)" class="px-2 py-1 border rounded">Edit</Link>
        </div>
      </div>
    </div>
  </div>
</template>
