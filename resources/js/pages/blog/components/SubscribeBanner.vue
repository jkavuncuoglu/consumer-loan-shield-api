<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <section
        class="my-12 rounded-2xl border border-yellow-300/50 bg-yellow-300/90 p-8 text-center text-zinc-900 dark:border-yellow-400/60 dark:bg-yellow-300"
    >
        <h3 class="text-xl font-semibold">Get the best of our blog delivered to you daily.</h3>
        <p class="mt-1 text-sm">No spam. Just top stories and updates.</p>
        <Link
            href="/subscribe"
            class="mt-4 inline-flex items-center justify-center rounded-full bg-zinc-900 px-5 py-2 text-sm font-medium text-white hover:bg-zinc-800"
        >
            Subscribe
        </Link>
    </section>
</template>
