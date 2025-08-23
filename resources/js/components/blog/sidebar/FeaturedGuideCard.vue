<script setup lang="ts">
defineProps<{
    title?: string;
    description?: string;
    href?: string;
}>();
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <h3 class="mb-2 text-sm font-medium">{{ title ?? 'Free Guide: Smarter Auto Loans' }}</h3>
        <p class="mb-3 text-xs text-zinc-600 dark:text-zinc-300">
            {{ description ?? 'Learn the tactics dealers use and how to secure a fair, affordable loan.' }}
        </p>
        <a
            :href="href ?? '/downloads/smarter-auto-loans.pdf'"
            class="inline-flex w-full items-center justify-center rounded bg-zinc-900 px-3 py-2 text-sm font-semibold text-white hover:bg-zinc-800"
            download
        >
            Download Guide
        </a>
    </div>
</template>
