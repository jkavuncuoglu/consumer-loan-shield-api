<script setup lang="ts">
import ThemeToggle from '@/components/ThemeToggle.vue';
import type { BreadcrumbItemType } from '@/types';
import { Link } from '@inertiajs/vue3';

import { HomeIcon } from 'lucide-vue-next';
import { onMounted, onBeforeUnmount, ref } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import WebsiteUserNav from '@/components/WebsiteUserNav.vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Analyze dropdown state (click-to-toggle)
const showAnalyze = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);

function toggleAnalyze() {
    showAnalyze.value = !showAnalyze.value;
}
function closeAnalyze() {
    showAnalyze.value = false;
}
function onDocumentClick(e: MouseEvent) {
    if (!showAnalyze.value) return;
    const target = e.target as Node | null;
    const root = dropdownRef.value as HTMLElement | null;
    if (root && target && !root.contains(target)) {
        closeAnalyze();
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
});
</script>

<template>
    <header class="sticky top-0 z-40 w-full border-b border-zinc-200/70 bg-white/80 backdrop-blur-md dark:border-zinc-800/60 dark:bg-zinc-950/70 shadow-lg">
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
                <div class="relative" ref="dropdownRef">
                    <button
                        type="button"
                        @click.stop="toggleAnalyze"
                        @keydown.escape.prevent.stop="closeAnalyze"
                        class="inline-flex items-center gap-1 text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white"
                        aria-haspopup="menu"
                        :aria-expanded="showAnalyze ? 'true' : 'false'"
                    >
                        Analyze
                        <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                    </button>
                    <div
                        v-show="showAnalyze"
                        class="absolute right-0 top-8.5 mt-2 w-36 rounded-md border border-zinc-200 bg-white py-1 dark:border-zinc-800 dark:bg-zinc-900"
                        role="menu"
                        @keydown.escape.prevent.stop="closeAnalyze"
                    >
                        <Link href="/analyze/car_loan" class="block px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white" @click="closeAnalyze">Analyze Car Loan</Link>
                        <Link href="/analyze/housing_loan" class="block px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white" @click="closeAnalyze">Analyze Housing Loan</Link>
                        <Link href="/analyze/personal_loan" class="block px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white" @click="closeAnalyze">Analyze Personal Loan</Link>
                    </div>
                </div>
                <Link href="/blog" class="text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">Blog</Link>
                <Link href="/contact-us" class="text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white">Contact</Link>
                <WebsiteUserNav />
                <ThemeToggle class="inline-flex h-10 w-10 items-center justify-center text-[#1b1b18] dark:text-[#EDEDEC]" />
            </nav>
        </div>
    </header>
    <Breadcrumbs :breadcrumbs="breadcrumbs" />
</template>

<style scoped></style>
