<script setup lang="ts">
const props = defineProps<{
    author: {
        name: string;
        avatar?: string | null;
        bio?: string | null;
        title?: string | null;
    };
}>();
</script>

<template>
    <div class="flex items-start gap-4 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <img
            v-if="author.avatar"
            :src="author.avatar"
            :alt="author.name"
            class="h-12 w-12 rounded-full object-cover ring-1 ring-zinc-200 dark:ring-zinc-800"
        />
        <div v-else class="flex h-12 w-12 items-center justify-center rounded-full bg-zinc-200 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
            <span class="text-sm font-semibold">{{ author.name?.[0] ?? '?' }}</span>
        </div>
        <div class="min-w-0">
            <div class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                {{ author.name }}
            </div>
            <div v-if="author.title" class="truncate text-xs text-zinc-600 dark:text-zinc-400">
                {{ author.title }}
            </div>
            <p v-if="author.bio" class="mt-1 text-sm text-zinc-700 dark:text-zinc-300">
                {{ author.bio }}
            </p>
        </div>
    </div>
</template>
