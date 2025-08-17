<script setup lang="ts">
import ThemeToggle from '@/components/ThemeToggle.vue';
import type { BreadcrumbItemType } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

import { HomeIcon } from 'lucide-vue-next';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const isMobileMenuOpen = ref(false);
function toggleMobileMenu() {
    isMobileMenuOpen.value = !isMobileMenuOpen.value;
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
</script>

<template>
    <header class="sticky top-0 z-40 w-full border-b border-zinc-200/70 bg-white/80 backdrop-blur-md dark:border-zinc-800/60 dark:bg-zinc-950/70">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 md:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <Link href="/" class="flex items-center gap-2">
                    <span
                        class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-zinc-300 text-zinc-900 dark:border-zinc-700 dark:text-zinc-100"
                    >
                        <!-- simple shield icon -->
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M12 3l7 3v5c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-3z" />
                        </svg>
                    </span>
                    <span class="font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ appName }}</span>
                </Link>
            </div>

            <nav class="hidden items-center gap-6 text-sm md:flex">
                <Link href="/" class="text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">
                    <HomeIcon class="h-4 w-4" />
                </Link>
                <Link href="/analyze" class="text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">Analyze</Link>
                <Link href="/faq" class="text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">FAQ</Link>
                <Link href="/blog" class="text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">Blog</Link>
                <Link href="/contact-us" class="text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">Contact</Link>
                <Link
                    href="/login"
                    class="rounded-full border border-blue-600 bg-blue-600 px-4 py-1.5 text-sm font-medium text-white shadow-sm hover:border-zinc-400 dark:border-zinc-700 dark:text-zinc-900 dark:hover:border-blue-600"
                    >Sign In</Link
                >
                <ThemeToggle class="inline-flex h-10 w-10 items-center justify-center text-[#1b1b18] dark:text-[#EDEDEC]" />
            </nav>
        </div>
    </header>
</template>

<style scoped></style>
