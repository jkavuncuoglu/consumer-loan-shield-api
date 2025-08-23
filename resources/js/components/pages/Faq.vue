<template>
    <section class="bg-white py-14 md:py-20 dark:bg-zinc-950">
        <div class="mx-auto max-w-4xl px-4 lg:px-8">
            <h3 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-white">Frequently asked questions</h3>
            <div class="mt-6 space-y-4">
                <details class="group rounded-lg border border-zinc-200 p-5 dark:border-zinc-800">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-medium text-zinc-900 dark:text-zinc-100">
                        Is this free to use?
                        <span class="ml-3 text-zinc-500 transition group-open:rotate-180">
                            <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor"><path d="M10 12.5l-5-5h10l-5 5z" /></svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">Yes, you can start for free and use the calculator without limits.</p>
                </details>

                <details class="group rounded-lg border border-zinc-200 p-5 dark:border-zinc-800">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-medium text-zinc-900 dark:text-zinc-100">
                        Do you affect my credit score?
                        <span class="ml-3 text-zinc-500 transition group-open:rotate-180">
                            <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor"><path d="M10 12.5l-5-5h10l-5 5z" /></svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">No. Our tools do not run a credit check.</p>
                </details>

                <details class="group rounded-lg border border-zinc-200 p-5 dark:border-zinc-800">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-medium text-zinc-900 dark:text-zinc-100">
                        Can I compare multiple offers?
                        <span class="ml-3 text-zinc-500 transition group-open:rotate-180">
                            <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor"><path d="M10 12.5l-5-5h10l-5 5z" /></svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">Yes. Enter different amounts, rates, and terms to see side‑by‑side totals.</p>
                </details>
            </div>
        </div>
    </section>
</template>

<script setup lang="ts">
defineOptions({ name: 'Faq' });
</script>
