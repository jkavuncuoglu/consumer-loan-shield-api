<script setup lang="ts">
type TagView = { id: number; name: string; slug: string; posts_count: number };

const props = defineProps<{
    tags: TagView[];
}>();
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <div class="mb-2 text-sm font-medium">Tags</div>
        <div class="flex flex-wrap gap-2">
            <span v-for="t in props.tags" :key="t.id" class="rounded-full border border-zinc-200 px-3 py-1 text-xs dark:border-zinc-800">
                #{{ t.name }} <span class="text-zinc-500">({{ t.posts_count }})</span>
            </span>
        </div>
    </div>
</template>
