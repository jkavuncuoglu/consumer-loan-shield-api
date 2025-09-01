<script setup lang="ts">
import { computed } from 'vue';

const homeUrl = computed(() => '/');
</script>

<template>
    <div class="mx-auto flex min-h-dvh max-w-2xl items-center justify-center px-6">
        <div class="w-full text-center">
            <div class="mx-auto mb-8 flex items-center justify-center">
                <a
                    :href="homeUrl"
                    class="inline-flex items-center gap-2 rounded-xl bg-secondary/60 px-3 py-2 text-sm font-medium text-foreground/80 ring-1 ring-border transition hover:bg-secondary hover:text-foreground"
                >
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 3l7 3v5c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-3z" />
                        </svg>
                    </span>
                    <span class="text-sm">Consumer Loan Shield</span>
                </a>
            </div>

            <div class="rounded-2xl bg-white p-8 shadow-lg md:p-10 dark:bg-gray-900">
                <p class="text-xs font-medium tracking-wider text-muted-foreground uppercase">Error 404</p>
                <h1 class="mt-2 text-3xl font-semibold text-gray-900 md:text-4xl dark:text-gray-100">Page not found</h1>
                <p class="mt-3 text-[15px] leading-relaxed text-muted-foreground">
                    The page you’re looking for doesn’t exist, has been moved, or is temporarily unavailable.
                </p>

                <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a
                        :href="homeUrl"
                        class="rounded-xl bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow transition hover:bg-emerald-700 hover:bg-emerald-600 dark: bg-emerald-700 hover:bg-emerald-600 dark:hover:bg-emerald-700 hover:bg-emerald-600"
                    >
                        Go to homepage
                    </a>
                    <button
                        type="button"
                        class="rounded-xl bg-gray-100 px-4 py-2 text-sm font-medium text-gray-800 ring-1 ring-border transition hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                        @click="history.back()"
                    >
                        Go back
                    </button>
                </div>
            </div>

            <p class="mt-6 text-xs text-muted-foreground">If you believe this is an error, please contact support.</p>
        </div>
    </div>
</template>
