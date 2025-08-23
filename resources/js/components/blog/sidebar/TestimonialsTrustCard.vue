<script setup lang="ts">
defineProps<{
    testimonials?: Array<{ quote: string; author?: string }>;
    badges?: string[]; // image URLs
}>();
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <h3 class="mb-2 text-sm font-medium">What readers say</h3>

        <div class="space-y-3">
            <blockquote class="rounded bg-zinc-50 p-3 text-xs text-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                “Clear and actionable. Saved me thousands.” <span class="font-medium">— Alex R.</span>
            </blockquote>
            <blockquote class="rounded bg-zinc-50 p-3 text-xs text-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                “The best breakdown of dealer tactics I’ve read.” <span class="font-medium">— Priya K.</span>
            </blockquote>
        </div>

        <div class="mt-3">
            <div class="mb-1 text-xs text-zinc-500">Trusted by readers from</div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded border px-2 py-1 text-[10px] text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">CAR BUYERS CLUB</span>
                <span class="rounded border px-2 py-1 text-[10px] text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">FINANCE SMART</span>
                <span class="rounded border px-2 py-1 text-[10px] text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">AUTO PRO</span>
            </div>
        </div>
    </div>
</template>
